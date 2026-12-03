<?php

namespace App;

enum BudgetItemType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Financing = 'financing';
}
