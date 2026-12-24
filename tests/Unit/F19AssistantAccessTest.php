<?php
namespace Tests\Unit;

use App\Services\F19Assistant\Access;
use Illuminate\Auth\GenericUser;
use PHPUnit\Framework\TestCase;

class F19AssistantAccessTest extends TestCase
{
    public function test_only_authenticated_user_35_can_access(): void
    {
        $this->assertFalse(Access::allows(null));
        $this->assertTrue(Access::allows(new GenericUser(['id'=>35])));
        $this->assertTrue(Access::allows(new GenericUser(['id'=>'35'])));
        $this->assertFalse(Access::allows(new GenericUser(['id'=>34])));
        $this->assertFalse(Access::allows(new GenericUser(['id'=>36])));
        $this->assertFalse(Access::allows(new GenericUser(['id'=>350])));
        $this->assertFalse(Access::allows(new GenericUser(['id'=>'35abc'])));
    }
}
