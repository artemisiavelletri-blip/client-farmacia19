<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Promotion extends Model
{
    use HasFactory;

    /**
     * Tabella associata al model.
     */
    protected $table = 'discount';


    /**
     * Campi assegnabili.
     */
    protected $fillable = [
        'doctor_id',
        'token',
        'name',
        'description',

        'all_products',

        'product_id',
        'category_id',
        'subcategory_id',
        'brand_id',

        'percentage',
        'fixDiscount',

        'start_date',
        'end_date',

        'minimum_purchase',
        'max_use',

        'user',
        'active',
    ];


    /**
     * Cast automatici.
     */
    protected $casts = [
        'all_products'     => 'boolean',
        'active'           => 'boolean',

        'percentage'       => 'decimal:2',
        'fixDiscount'      => 'decimal:2',
        'minimum_purchase' => 'decimal:2',

        'start_date'       => 'date',
        'end_date'         => 'date',

        'max_use'          => 'integer',
    ];


    /* =========================================================
       RELAZIONI
    ========================================================= */


    /**
     * Prodotto specifico associato al coupon.
     */
    public function product()
    {
        return $this->belongsTo(
            Product::class,
            'product_id'
        );
    }


    /**
     * Brand associato al coupon.
     */
    public function brand()
    {
        return $this->belongsTo(
            Brand::class,
            'brand_id'
        );
    }


    /**
     * Categoria associata al coupon.
     */
    public function category()
    {
        return $this->belongsTo(
            Category::class,
            'category_id'
        );
    }


    /**
     * Sottocategoria associata al coupon.
     */
    public function subcategory()
    {
        return $this->belongsTo(
            SubCategory::class,
            'subcategory_id'
        );
    }


    /**
     * Elementi del carrello ai quali è stato applicato
     * questo coupon.
     */
    public function cartItems()
    {
        return $this->belongsToMany(
            CartItem::class,
            'cart_item_discount',
            'discount_id',
            'cart_item_id'
        );
    }


    /* =========================================================
       VALIDITÀ COUPON
    ========================================================= */

    /**
     * Verifica se il coupon è attualmente valido.
     */
    public function isValid(): bool
    {
        if (!$this->active) {
            return false;
        }


        $today = now()->startOfDay();


        /*
         * Non ancora iniziato.
         */
        if (
            $this->start_date &&
            $this->start_date->startOfDay()->gt($today)
        ) {
            return false;
        }


        /*
         * Scaduto.
         */
        if (
            $this->end_date &&
            $this->end_date->endOfDay()->lt($today)
        ) {
            return false;
        }


        return true;
    }


    /* =========================================================
       APPLICABILITÀ AL PRODOTTO
    ========================================================= */

    /**
     * Controlla se questo coupon è applicabile
     * a un determinato prodotto.
     */
    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appliesToProduct(?Product $product): bool
    {
        if (!$product) return false;
        if ($this->doctor_id !== null) {
            return $this->doctor?->isProductEligible($product) ?? false;
        }
        /*
         * Tutti i prodotti.
         */
        if ($this->all_products) {
            return true;
        }


        /*
         * Prodotto specifico.
         */
        if (
            $this->product_id &&
            (int) $this->product_id === (int) $product->id
        ) {
            return true;
        }


        /*
         * Brand.
         */
        if (
            $this->brand_id &&
            (int) $this->brand_id === (int) $product->brand_id
        ) {
            return true;
        }


        /*
         * Categoria + sottocategoria.
         *
         * Se sono presenti entrambe, il prodotto
         * deve appartenere a entrambe.
         */
        if (
            $this->category_id &&
            $this->subcategory_id
        ) {
            return
                (int) $this->category_id === (int) $product->category_id
                &&
                (int) $this->subcategory_id === (int) $product->subcategory_id;
        }


        /*
         * Solo sottocategoria.
         */
        if (
            $this->subcategory_id &&
            (int) $this->subcategory_id === (int) $product->subcategory_id
        ) {
            return true;
        }


        /*
         * Solo categoria.
         */
        if (
            $this->category_id &&
            (int) $this->category_id === (int) $product->category_id
        ) {
            return true;
        }


        return false;
    }


    /* =========================================================
       APPLICATION TYPE
    ========================================================= */

    /**
     * Restituisce il tipo di applicazione da utilizzare
     * nella card e nella modal.
     *
     * Possibili valori:
     *
     * all_products
     * product
     * brand
     * category
     */
    public function getApplicationTypeAttribute(): ?string
    {
        if ($this->doctor_id && !$this->all_products) return "doctor";
        /*
         * Tutti i prodotti.
         */
        if ($this->all_products) {
            return 'all_products';
        }


        /*
         * Prodotto specifico.
         */
        if ($this->product_id) {
            return 'product';
        }


        /*
         * Brand.
         */
        if ($this->brand_id) {
            return 'brand';
        }


        /*
         * Categoria e/o sottocategoria.
         *
         * Anche quando esiste una sottocategoria
         * restituiamo "category", perché graficamente
         * vogliamo mostrare sempre:
         *
         * Categoria
         * Nome categoria / Nome sottocategoria
         */
        if (
            $this->category_id ||
            $this->subcategory_id
        ) {
            return 'category';
        }


        return null;
    }


    /* =========================================================
       APPLICATION LABEL
    ========================================================= */

    /**
     * Restituisce il testo da visualizzare sotto
     * Prodotto / Brand / Categoria / Valido su.
     */
    public function getApplicationLabelAttribute(): ?string
    {
        if ($this->doctor_id && !$this->all_products) return "Prodotti e brand associati al medico";
        /*
         * =====================================================
         * TUTTI I PRODOTTI
         * =====================================================
         */

        if ($this->all_products) {
            return 'Tutti i prodotti';
        }


        /*
         * =====================================================
         * PRODOTTO
         * =====================================================
         */

        if ($this->product_id) {

            if ($this->product) {

                /*
                 * Se il campo del prodotto nel tuo DB
                 * si chiama diversamente da "name",
                 * cambia questa riga.
                 */
                return $this->product->name;
            }

            return null;
        }


        /*
         * =====================================================
         * BRAND
         * =====================================================
         */

        if ($this->brand_id) {

            if ($this->brand) {

                return $this->brand_name ?? $this->brand?->name;
            }

            return null;
        }


        /*
         * =====================================================
         * CATEGORIA + SOTTOCATEGORIA
         * =====================================================
         */

        if (
            $this->category_id &&
            $this->subcategory_id
        ) {

            $categoryName =
                $this->category
                    ? $this->category->name
                    : null;


            $subcategoryName =
                $this->subcategory
                    ? $this->subcategory->name
                    : null;


            /*
             * Entrambe disponibili.
             *
             * Esempio:
             *
             * Viso / Idratazione
             */
            if (
                $categoryName &&
                $subcategoryName
            ) {

                return
                    $categoryName
                    .
                    ' / '
                    .
                    $subcategoryName;
            }


            /*
             * Abbiamo trovato solo la categoria.
             */
            if ($categoryName) {
                return $categoryName;
            }


            /*
             * Abbiamo trovato solo la sottocategoria.
             */
            if ($subcategoryName) {
                return $subcategoryName;
            }


            return null;
        }


        /*
         * =====================================================
         * SOLO CATEGORIA
         * =====================================================
         */

        if ($this->category_id) {

            return $this->category
                ? $this->category->name
                : null;
        }


        /*
         * =====================================================
         * SOLO SOTTOCATEGORIA
         * =====================================================
         *
         * Manteniamo questo caso per sicurezza.
         *
         * application_type sarà comunque "category".
         */

        if ($this->subcategory_id) {

            return $this->subcategory
                ? $this->subcategory->name
                : null;
        }


        return null;
    }

    public function getApplicationUrlAttribute(): ?string
    {
        /*
         * =====================================================
         * PRODOTTO SINGOLO
         * =====================================================
         *
         * /shop-single/{minsan}
         *
         * Se minsan non esiste usa EAN.
         */
        if ($this->product_id && $this->product) {

            $productCode = !empty($this->product->minsan)
                ? $this->product->minsan
                : $this->product->ean;

            if (!empty($productCode)) {
                return url('/shop-single/' . $productCode);
            }

            return null;
        }


        /*
         * =====================================================
         * BRAND
         * =====================================================
         *
         * Esempio:
         * /shop-search?brand=4
         */
        if ($this->brand_id) {

            return url(
                '/shop-search?brand=' . $this->brand_id
            );
        }


        /*
         * =====================================================
         * CATEGORIA + SOTTOCATEGORIA
         * =====================================================
         *
         * Esempio:
         * /shop-grid/token_bh70fxmz?sub_category=23
         */
        if (
            $this->category_id &&
            $this->subcategory_id &&
            $this->category
        ) {

            if (!empty($this->category->token)) {

                return url(
                    '/shop-grid/'
                    . $this->category->token
                    . '?sub_category='
                    . $this->subcategory_id
                );

            }

            return null;
        }


        /*
         * =====================================================
         * SOLO CATEGORIA
         * =====================================================
         *
         * Esempio:
         * /shop-grid/token_bh70fxmz
         */
        if (
            $this->category_id &&
            $this->category
        ) {

            if (!empty($this->category->token)) {

                return url(
                    '/shop-grid/'
                    . $this->category->token
                );

            }

            return null;
        }


        /*
         * =====================================================
         * NESSUNA DESTINAZIONE
         * =====================================================
         */
        return null;
    }
}