<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends GenericController
{
    protected string $modelClass = Category::class;
}