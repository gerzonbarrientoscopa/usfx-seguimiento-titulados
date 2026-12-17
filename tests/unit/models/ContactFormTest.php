<?php

namespace tests\unit\models;

use app\models\ContactForm;
use yii\mail\MessageInterface;

class ContactFormTest extends \Codeception\Test\Unit
{
    /**
     * @var \UnitTester
     */
    public $tester;

    public function testEmailIsSentOnContact()
    {
        $model = new ContactForm();

        $model->attributes = [
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'subject' => 'very important letter subject',
            'body' => 'body of current message',
            'verifyCode' => 'testme',
        ];

        expect($model->contact('admin@example.com'))->toBeTrue();

        // using Yii2 module actions to check email was sent
        $this->tester->seeEmailIsSent();

        /** @var MessageInterface $emailMessage */
        $emailMessage = $this->tester->grabLastSentEmail();
        expect($emailMessage)->toBeInstanceOf(MessageInterface::class);
        expect($emailMessage->getTo())->arrayToHaveKey('admin@example.com');
        expect($emailMessage->getFrom())->arrayToHaveKey('noreply@example.com');
        expect($emailMessage->getReplyTo())->arrayToHaveKey('tester@example.com');
        expect($emailMessage->getSubject())->toEqual('very important letter subject');
        expect($emailMessage->toString())->stringToContainString('body of current message');
    }
}
