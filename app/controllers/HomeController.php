<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('home', [
            'title'     => 'Welcome',
            'favorites' => Product::featured([1, 7, 12, 28]),
        ]);
    }
}
