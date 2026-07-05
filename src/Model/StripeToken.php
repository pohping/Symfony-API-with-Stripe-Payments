<?php

namespace App\Model;

final class StripeToken
{
    private string $token = '';


    public function setToken(string $token)
    {
        $this->token = $token;

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }
}
