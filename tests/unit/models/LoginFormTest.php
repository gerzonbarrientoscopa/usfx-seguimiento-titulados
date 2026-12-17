<?php

namespace tests\unit\models;

use app\models\LoginForm;

class LoginFormTest extends \Codeception\Test\Unit
{
    private $model;

    protected function _after()
    {
        \Yii::$app->user->logout();
    }

    public function testLoginNoUser()
    {
        $this->model = new LoginForm([
            'username' => 'not_existing_username',
            'password' => 'not_existing_password',
        ]);

        expect($this->model->login())->toBeFalse();
        expect(\Yii::$app->user->isGuest)->toBeTrue();
    }

    public function testLoginWrongPassword()
    {
        $this->model = new LoginForm([
            'username' => 'demo',
            'password' => 'wrong_password',
        ]);

        expect($this->model->login())->toBeFalse();
        expect(\Yii::$app->user->isGuest)->toBeTrue();
        expect($this->model->errors)->arrayToHaveKey('password');
    }

    public function testLoginCorrect()
    {
        $this->model = new LoginForm([
            'username' => 'demo',
            'password' => 'demo',
        ]);

        expect($this->model->login())->toBeTrue();
        expect(\Yii::$app->user->isGuest)->toBeFalse();
        expect($this->model->errors)->arrayNotToHaveKey('password');
    }

}
