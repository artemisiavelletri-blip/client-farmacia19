<?php
namespace Tests\Unit;
use App\Services\F19Assistant\Budget;
use PHPUnit\Framework\TestCase;

class F19AssistantBudgetTest extends TestCase {
    private function settings(bool $unlimited): object {
        return (object)['unlimited_budget'=>$unlimited,'monthly_budget_micro'=>5000000,'daily_limit'=>250,'monthly_limit'=>5000];
    }
    public function test_capped_budget_respects_reservation_and_boundary(): void {
        $s=$this->settings(false);
        $this->assertFalse(Budget::limitReached($s,1,1,4999000,1000));
        $this->assertTrue(Budget::limitReached($s,1,1,4999000,1001));
        $this->assertTrue(Budget::limitReached($s,1,1,5000000,1));
    }
    public function test_unlimited_budget_bypasses_only_money(): void {
        $s=$this->settings(true);
        $this->assertFalse(Budget::limitReached($s,1,1,5000000,1000));
        $this->assertTrue(Budget::limitReached($s,250,250,5000000,1000));
        $this->assertTrue(Budget::limitReached($s,1,5000,5000000,1000));
        $s->unlimited_budget=false;
        $this->assertTrue(Budget::limitReached($s,1,1,5000000,1000));
    }
}
