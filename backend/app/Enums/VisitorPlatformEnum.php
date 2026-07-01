<?php

namespace App\Enums;

enum VisitorPlatformEnum: string
{
    case BLINKIT = 'blinkit';
    case SWIGGY = 'swiggy';
    case ZOMATO = 'zomato';
    case AMAZON = 'amazon';
    case FLIPKART = 'flipkart';
    case COURIER = 'courier';
    case MILK = 'milk';
    case LAUNDRY = 'laundry';
    case MAID = 'maid';
    case OTHER = 'other';
}
