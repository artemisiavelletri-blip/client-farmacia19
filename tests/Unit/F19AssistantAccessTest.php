<?php
namespace Tests\Unit;

use App\Services\F19Assistant\Access;
use Illuminate\Auth\GenericUser;
use PHPUnit\Framework\TestCase;

final class F19AssistantAccessTest extends TestCase
{
    public function test_access_mode_matrix(): void
    {
        $test = new GenericUser(['id'=>35]);
        $other = new GenericUser(['id'=>42]);
        $guest = null;
        $matrix = [
            'off'=>[false,false,false],
            'test'=>[true,false,false],
            'authenticated'=>[true,true,false],
            'public'=>[true,true,true],
            'invalid'=>[false,false,false],
        ];
        foreach ($matrix as $mode=>$expected) {
            $settings=(object)['enabled'=>true,'access_mode'=>$mode,'test_user_ids'=>'35'];
            self::assertSame($expected, [
                Access::allows($test,$settings),Access::allows($other,$settings),Access::allows($guest,$settings),
            ], $mode);
        }
        self::assertFalse(Access::allows($guest,(object)['enabled'=>false,'access_mode'=>'public']));
        self::assertTrue(Access::allows($test,(object)['enabled'=>true]));
        self::assertFalse(Access::allows($other,(object)['enabled'=>true]));
        self::assertTrue(Access::allows($other,(object)['enabled'=>true,'access_mode'=>'test','test_user_ids'=>'35,42']));
    }
}
