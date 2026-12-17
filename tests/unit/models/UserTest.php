<?php

namespace tests\unit\models;

use app\models\User;

class UserTest extends \Codeception\Test\Unit
{
    public function testFindUserById()
    {
        expect($user = User::findIdentity(100))->notToBeEmpty();
        expect($user->username)->toEqual('admin');

        expect(User::findIdentity(999))->toBeEmpty();
    }

    public function testFindUserByAccessToken()
    {
        expect($user = User::findIdentityByAccessToken('100-token'))->notToBeEmpty();
        expect($user->username)->toEqual('admin');

        expect(User::findIdentityByAccessToken('non-existing'))->toBeEmpty();
    }

    public function testFindUserByUsername()
    {
        expect($user = User::findByUsername('admin'))->notToBeEmpty();
        expect(User::findByUsername('not-admin'))->toBeEmpty();
    }

    /**
     * @depends testFindUserByUsername
     */
    public function testValidateUser($user)
    {
        $user = User::findByUsername('admin');
        expect($user->validateAuthKey('test100key'))->toBeTrue();
        expect($user->validateAuthKey('test102key'))->toBeFalse();

        expect($user->validatePassword('admin'))->toBeTrue();
        expect($user->validatePassword('123456'))->toBeFalse();
    }

}
