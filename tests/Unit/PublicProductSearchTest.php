<?php

namespace Tests\Unit;

use App\Services\PublicProductSearch;
use PHPUnit\Framework\TestCase;

class PublicProductSearchTest extends TestCase
{
    public function test_common_root_matches_product(): void
    {
        $service = new PublicProductSearch();
        $this->assertSame(0, $service->similarityScore(['mycollagene'], 'MYCOLLAGENE 30 COMPRESSE'));
        $this->assertGreaterThan(0, $service->similarityScore(['mycollagene'], 'MYCOLLAGLAB'));
        $this->assertGreaterThan(0, $service->similarityScore(['mycollagene'], 'MYCOLLAG LAB'));
        $this->assertNull($service->similarityScore(['mycollagene'], 'Crema idratante avene'));
    }

    public function test_brand_root_beats_generic_word(): void
    {
        $service = new PublicProductSearch();
        $needle = ['mycollagene'];
        $brand = $service->similarityScore($needle, 'MYCOLLAGENLAB');
        $generic = $service->similarityScore($needle, 'Alfasigma Amedial Plus Integratore Collagene Ossa e Cartilagini, 20 Bustine');
        $this->assertNotNull($brand);
        $this->assertNotNull($generic);
        $this->assertLessThan($generic, $brand);
        $this->assertLessThan($brand, $service->similarityScore($needle, 'MYCOLLAGENE'));
    }

    public function test_typo_and_multiple_words(): void
    {
        $service = new PublicProductSearch();
        $this->assertNotNull($service->similarityScore(['colagene'], 'Collagene in polvere'));
        $this->assertNotNull($service->similarityScore(['collagene', '10'], 'COLLAGENE 10MG'));
        $this->assertNull($service->similarityScore(['collagene', '10'], 'COLLAGENE 100MG'));
        $this->assertNull($service->similarityScore(['collagene', 'fragola'], 'COLLAGENE limone'));
    }
}
