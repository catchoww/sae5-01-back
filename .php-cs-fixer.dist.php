<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfig;

$finder = new Finder()
    ->in(__DIR__)
    ->exclude(['var', 'tests/Support/_generated', 'tests/_output'])
    ->notPath('config/bundles.php')
    ->notPath('config/reference.php');

return new Config()
    ->setParallelConfig(new ParallelConfig(4, 20))
    ->setRules([
        '@Symfony' => true,
        'new_expression_parentheses' => ['use_parentheses' => false],
    ])
    ->setFinder($finder);
