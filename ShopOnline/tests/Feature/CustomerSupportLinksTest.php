<?php

namespace Tests\Feature;

use Tests\TestCase;

class CustomerSupportLinksTest extends TestCase
{
    public function test_customer_support_widget_offers_phone_and_zalo_links(): void
    {
        $this->view('partials.customer-support')
            ->assertSee('href="tel:0886505029"', false)
            ->assertSee('href="https://zalo.me/0886505029"', false)
            ->assertSee('Nhắn tin qua Zalo');
    }
}
