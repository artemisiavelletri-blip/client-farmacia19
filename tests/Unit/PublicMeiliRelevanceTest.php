<?php

namespace Tests\Unit;

use App\Services\MeiliPublicProductSearch;
use App\Services\PublicMeiliClient;
use App\Services\PublicProductSearch;
use PHPUnit\Framework\TestCase;

class PublicMeiliRelevanceTest extends TestCase
{
    public function test_mycollagenlab_precedes_generic_collagene(): void
    {
        $meili = new MeiliPublicProductSearch(new PublicMeiliClient());
        $sql = new PublicProductSearch();
        $search = 'mycollagene';
        $this->assertSame('mycollag', $meili->rootQuery($search));
        $specific = $meili->relevance(['name' => 'MyCollagenLab'], $search, $sql, true);
        $generic = $meili->relevance(['name' => 'Alfasigma Amedial Plus Integratore Collagene Ossa'], $search, $sql, false);
        $exact = $meili->relevance(['name' => 'MyCollagene'], $search, $sql, false);
        $this->assertNotNull($specific);
        $this->assertLessThan($generic, $specific);
        $this->assertLessThan($specific, $exact);
    }

    public function test_exact_numeric_code_and_unrelated_root(): void
    {
        $meili = new MeiliPublicProductSearch(new PublicMeiliClient());
        $sql = new PublicProductSearch();
        $this->assertNull($meili->rootQuery('931809952'));
        $this->assertSame(0, $meili->relevance(['minsan' => '931809952'], '931809952', $sql, false));
        $this->assertNull($meili->relevance(['name' => 'Prodotto non pertinente'], 'mycollagene', $sql, true));
    }
}
