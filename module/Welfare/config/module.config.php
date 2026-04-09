<?php
namespace Welfare;

use Laminas\Router\Http\Segment;

return [
    'router' => [
        'routes' => [

            // ----------------- Welfare main route -----------------
            'welfare' => [
                'type' => Segment::class,
                'options' => [
                    'route' => '/welfare[/:action][/:id]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
            ],

            // ----------------- Nominee routes -----------------
            'nominee' => [
                'type' => Segment::class,
                'options' => [
                    'route' => '/nominee[/:action][/:id]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[0-9]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\NomineeController::class,
                        'action'     => 'semsonominee', // default action = list nominees
                    ],
                ],
                'may_terminate' => true,
            ],
             'nomineemaster' => [
                'type' => Segment::class,
                'options' => [
                    'route' => '/nomineemaster[/:action][/:id]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[0-9]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\MasterController::class,
                        'action'     => 'welfareamount', // default action = list nominees
                    ],
                ],  
                'may_terminate' => true,
            ],
            'payment' => [
                'type' => Segment::class,
                'options' => [
                    'route' => '/payment[/:action][/:id]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[0-9]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\PaymentController::class,
                        'action'     => 'payment', // default action = list nominees
                    ],
                ],
                'may_terminate' => true,
            ],
            

        ],
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            __DIR__ . '/../view',
        ],
    ],
];

