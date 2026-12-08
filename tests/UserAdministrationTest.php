<?php
declare(strict_types=1);
namespace Corpsakademie\Tests;

use Corpsakademie\Tests\Support\Fixture;
use OTPHP\TOTP;

final class UserAdministrationTest extends Fixture
{
    private function loginAs(string $email,string $role): void
    {
        $user=$this->account($email,$role,'Test Administration');
        $secret=$this->c->mfa->newSecret();
        $otp=TOTP::createFromSecret($secret);
        $this->c->mfa->enroll((int)$user['id'],$secret,$otp->at($this->clock->timestamp));
        $this->clock->advance(30);
        $this->login($email);
        $this->request('POST','/sicherheit/code',['_csrf'=>$this->csrf(),'code'=>$otp->at($this->clock->timestamp)]);
    }

    public function testAdministratorCanInviteOnlyReferentAccounts(): void
    {
        $this->loginAs('admin@example.test','admin');
        $page=$this->request('GET','/admin/benutzer');
        self::assertSame(200,$page->getStatusCode());
        self::assertStringContainsString('Referent einladen',$page->getContent());
        self::assertStringContainsString('<option value="instructor">Referent</option>',$page->getContent());
        self::assertStringNotContainsString('<option value="superadmin">',$page->getContent());

        $response=$this->request('POST','/admin/benutzer',[
            '_csrf'=>$this->csrf(),'action'=>'invite','name'=>'Neue Referentin',
            'email'=>'neue-referentin@example.test','role'=>'instructor',
        ]);
        self::assertSame(200,$response->getStatusCode());
        self::assertSame(['Referent'],$this->c->accounts->roles((int)$this->c->accounts->findByEmail('neue-referentin@example.test')['id']));

        $forbidden=$this->request('POST','/admin/benutzer',[
            '_csrf'=>$this->csrf(),'action'=>'invite','name'=>'Unbefugter Admin',
            'email'=>'neuer-admin@example.test','role'=>'admin',
        ]);
        self::assertSame(403,$forbidden->getStatusCode());
        self::assertNull($this->c->accounts->findByEmail('neuer-admin@example.test'));
    }

    public function testAdminNavigationIsConsistentAcrossProtectedViews(): void
    {
        $this->loginAs('admin@example.test','admin');
        $pages=[
            '/admin'=>'Übersicht',
            '/admin/seminare'=>'Seminare',
            '/admin/referenten'=>'Referenten',
            '/admin/anfragen'=>'Anfragen',
            '/admin/newsletter'=>'Newsletter',
            '/admin/kalender'=>'Kalender',
            '/admin/benutzer'=>'Benutzer',
        ];
        foreach ($pages as $path=>$label) {
            $response=$this->request('GET',$path);
            self::assertSame(200,$response->getStatusCode(),$path);
            self::assertSame(1,substr_count($response->getContent(),'aria-label="Verwaltung"'),$path);
            self::assertStringContainsString('aria-current="page">'.$label.'</a>',$response->getContent(),$path);
        }
    }
}
