<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Tag;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const QUEUE = 'f19_related_changes';

    // MySQL/MariaDB: DDL autocommit. Nessuna modifica alle colonne esistenti.
    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql','mariadb'], true)) {
            throw new RuntimeException('La sincronizzazione live richiede MySQL/MariaDB.');
        }
        if (DB::getTablePrefix() !== '') {
            throw new RuntimeException('Prefisso tabelle non previsto: verificare la configurazione.');
        }
        $p = (new Product())->getTable();
        $c = (new Category())->getTable();
        $b = (new Brand())->getTable();
        $g = (new ProductGroup())->getTable();
        $t = (new Tag())->getTable();
        $relation = (new Product())->tags();
        $pivot = $relation->getTable();
        $pid = $relation->getForeignPivotKeyName();
        $tid = $relation->getRelatedPivotKeyName();

        $fields = ['id','name','description','brand_id','category_id','subcategory_id','product_group_id','hidden'];
        $requirements = [
            $p => $fields, $c => ['id','hidden','name','token'], $b => ['id','name'],
            $g => ['id','name'], $t => ['id','name','slug'], $pivot => [$pid,$tid],
        ];
        foreach ($requirements as $table => $columns) {
            if (!Schema::hasTable($table) || !Schema::hasColumns($table, $columns)) {
                throw new RuntimeException('Schema non compatibile: '.$table.'. Nessun trigger installato.');
            }
        }
        $triggers = [];
        $add = function (string $name, string $table, string $event, string $body) use (&$triggers): void {
            $triggers[$name] = 'CREATE TRIGGER '.$this->q($name).' '.$event.' ON '.$this->q($table).' FOR EACH ROW '.$body;
        };
        $add('f19_related_p_ai', $p, 'AFTER INSERT', $this->enqueue('NEW.id'));
        $add('f19_related_p_ad', $p, 'AFTER DELETE', $this->enqueue('OLD.id'));
        $add('f19_related_p_au', $p, 'AFTER UPDATE',
            'BEGIN IF NOT ('.$this->same($fields).') THEN '.$this->enqueue('NEW.id').'; '
            .'IF NOT (OLD.id <=> NEW.id) THEN '.$this->enqueue('OLD.id').'; END IF; END IF; END');

        // BEFORE DELETE/UPDATE conserva i prodotti collegati anche quando
        // una FK CASCADE o SET NULL aggiorna/elimina figli senza trigger figli.
        foreach ([
            ['c',$c,'category_id',['id','hidden','name','token']],
            ['b',$b,'brand_id',['id','name']],
            ['g',$g,'product_group_id',['id','name']],
        ] as [$key,$table,$fk,$columns]) {
            $old = $this->enqueueSelect('SELECT id, 1 FROM '.$this->q($p).' WHERE '.$this->q($fk).' = OLD.id');
            $new = $this->enqueueSelect('SELECT id, 1 FROM '.$this->q($p).' WHERE '.$this->q($fk).' = NEW.id');
            $add('f19_related_'.$key.'_ai', $table, 'AFTER INSERT', $new);
            $add('f19_related_'.$key.'_bd', $table, 'BEFORE DELETE', $old);
            $add('f19_related_'.$key.'_bu', $table, 'BEFORE UPDATE',
                'BEGIN IF NOT ('.$this->same($columns).') THEN '.$old.'; '
                .'IF NOT (OLD.id <=> NEW.id) THEN '.$new.'; END IF; END IF; END');
        }

        $oldTag = $this->enqueueSelect('SELECT '.$this->q($pid).', 1 FROM '.$this->q($pivot).' WHERE '.$this->q($tid).' = OLD.id');
        $newTag = $this->enqueueSelect('SELECT '.$this->q($pid).', 1 FROM '.$this->q($pivot).' WHERE '.$this->q($tid).' = NEW.id');
        $add('f19_related_t_ai', $t, 'AFTER INSERT', $newTag);
        $add('f19_related_t_bd', $t, 'BEFORE DELETE', $oldTag);
        $add('f19_related_t_bu', $t, 'BEFORE UPDATE',
            'BEGIN IF NOT ('.$this->same(['id','name','slug']).') THEN '.$oldTag.'; '
            .'IF NOT (OLD.id <=> NEW.id) THEN '.$newTag.'; END IF; END IF; END');

        $add('f19_related_pt_ai', $pivot, 'AFTER INSERT', $this->enqueue('NEW.'.$this->q($pid)));
        $add('f19_related_pt_ad', $pivot, 'AFTER DELETE', $this->enqueue('OLD.'.$this->q($pid)));
        $add('f19_related_pt_au', $pivot, 'AFTER UPDATE',
            'BEGIN IF NOT ('.$this->same([$pid,$tid]).') THEN '.$this->enqueue('NEW.'.$this->q($pid)).'; '
            .'IF NOT (OLD.'.$this->q($pid).' <=> NEW.'.$this->q($pid).') THEN '.$this->enqueue('OLD.'.$this->q($pid)).'; END IF; END IF; END');

        if (Schema::hasTable(self::QUEUE)) {
            throw new RuntimeException('La tabella coda esiste già; verificare se la migrazione risulta applicata.');
        }
        foreach (array_keys($triggers) as $name) {
            if (DB::selectOne('SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?', [$name])) {
                throw new RuntimeException('Trigger già esistente: '.$name);
            }
        }

        $created = [];
        $tableCreated = false;
        try {
            Schema::create(self::QUEUE, function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->unsignedBigInteger('product_id')->primary();
                $table->unsignedBigInteger('revision')->default(1);
            });
            $tableCreated = true;
            foreach ($triggers as $name => $sql) {
                DB::unprepared($sql);
                $created[] = $name;
            }
        } catch (\Throwable $e) {
            // Evita trigger orfani che potrebbero impedire i salvataggi.
            foreach (array_reverse($created) as $name) DB::unprepared('DROP TRIGGER IF EXISTS '.$this->q($name));
            if ($tableCreated) Schema::dropIfExists(self::QUEUE);
            throw $e;
        }
    }

    private function q(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name)) throw new RuntimeException('Identificatore SQL non valido.');
        return '`'.$name.'`';
    }

    private function same(array $columns): string
    {
        // Confronto binario: distingue anche modifiche di maiuscole e accenti.
        return implode(' AND ', array_map(fn ($column) => '(BINARY OLD.'.$this->q($column).' <=> BINARY NEW.'.$this->q($column).')', $columns));
    }

    private function enqueue(string $expression): string
    {
        return 'INSERT INTO '.self::QUEUE.' (product_id,revision) VALUES ('.$expression.',1) ON DUPLICATE KEY UPDATE revision = revision + 1';
    }

    private function enqueueSelect(string $select): string
    {
        return 'INSERT INTO '.self::QUEUE.' (product_id,revision) '.$select.' ON DUPLICATE KEY UPDATE revision = revision + 1';
    }

    public function down(): void
    {
        foreach (['p_ai','p_ad','p_au','c_ai','c_bd','c_bu','b_ai','b_bd','b_bu','g_ai','g_bd','g_bu','t_ai','t_bd','t_bu','pt_ai','pt_ad','pt_au'] as $name) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$this->q('f19_related_'.$name));
        }
        Schema::dropIfExists(self::QUEUE);
    }
};
