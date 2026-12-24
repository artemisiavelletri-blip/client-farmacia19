<?php

namespace Tests\Unit;

use App\Services\F19Assistant\Notice;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;

class F19AssistantNoticeTest extends TestCase
{
    private function request(string $id): Request
    {
        $request=Request::create('/assistente-f19/status','GET');
        $request->setLaravelSession(new Store('test',new ArraySessionHandler(60)));
        $user=$this->createMock(Authenticatable::class);
        $user->method('getAuthIdentifier')->willReturn($id);
        $request->setUserResolver(fn()=>$user);
        return $request;
    }

    public function test_explicit_start_and_end_only_affect_assistant_session(): void
    {
        $r=$this->request('35');
        $r->session()->put('f19_assistant_filters',['query'=>'crema']);
        $r->session()->put('cart_test',123);
        $this->assertFalse(Notice::accepted($r));
        Notice::start($r);
        $this->assertTrue(Notice::accepted($r));
        $this->assertNull($r->session()->get('f19_assistant_filters'));
        $r->session()->put('f19_assistant_filters',['query'=>'crema']);
        Notice::end($r);
        $this->assertFalse(Notice::accepted($r));
        $this->assertNull($r->session()->get('f19_assistant_filters'));
        $this->assertSame(123,$r->session()->get('cart_test'));
    }

    public function test_history_id_is_opaque_stable_and_removed_on_end(): void
    {
        $r=$this->request('35');
        $this->assertNull(Notice::conversationId($r));
        Notice::start($r);
        $id=Notice::conversationId($r);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/D',$id);
        $this->assertSame($id,Notice::conversationId($r));
        Notice::end($r);
        $this->assertNull(Notice::conversationId($r));
        Notice::start($r);
        $this->assertNotSame($id,Notice::conversationId($r));
    }

    public function test_acknowledgment_is_bound_to_account_and_notice_version(): void
    {
        $r=$this->request('35');
        Notice::start($r);
        $other=$this->request('36');
        $other->session()->put(Notice::SESSION_KEY,$r->session()->get(Notice::SESSION_KEY));
        $this->assertFalse(Notice::accepted($other));
        $r->session()->put(Notice::SESSION_KEY.'.version','obsolete');
        $this->assertFalse(Notice::accepted($r));
    }
}
