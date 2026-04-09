<?php
namespace Hr;

use Laminas\Router\Http\Segment;

return [
    'router' => [ 
        'routes' =>[       
            'hr' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/hr[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],  
						'defaults' => [
							'controller' => Controller\IndexController::class,
							'action'     => 'index',
						],
					],
				], 
			'employee' => [
				'type'    => Segment::class,
				'options' => [
						'route'       => '/emp[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],        		
						'defaults' => [
								'controller' => Controller\EmployeeController::class,
								'action'     => 'index',
						],
				],
				'may_terminate' => true,
				'child_routes'  => [
					'defaults' => [
						'type'      => Segment::class,
						'options'   => [
							'route' => '/[:controller[/:action][/:id]]',
							'constraints' => [
								'controller'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'action'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'      => '[0-9]*',
							],
							'defaults' => [
							],
						],
					],
					'paginator' => [
						'type' => Segment::class,
						'options' => [
							'route' => '/[page/:page]',
							'constraints' => [
								'action'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'      => '[0-9]*', 
							],
							'defaults' => [
								'__NAMESPACE__' => 'Hr\Controller',
								'controller' => Controller\EmployeeController::class,
							],
						],
					],
				],
			],
			'waitinglist' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/waitinglist[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],  
						'defaults' => [
							'controller' => Controller\WaitinglistController::class,
							'action'     => 'index',
						],
					],
				],      
			'preport' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/pr-report[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],  
						'defaults' => [
							'controller' => Controller\PayrollReportController::class,
							'action'     => 'payregister',
						],
					],
				],       
			'master' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/master[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],  
						'defaults' => [
							'controller' => Controller\MasterController::class,
							'action'     => 'emptype',
						],
					],
				'may_terminate' => true,
				'child_routes'  => [
					'defaults' => [
						'type'      => Segment::class,
						'options'   => [
							'route' => '/[:controller[/:action][/:id]]',
							'constraints' => [
								'controller'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'action'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'      => '[0-9]*',
							],
							'defaults' => [
							],
						],
					],
					'paginator' => [
						'type' => Segment::class,
						'options' => [
							'route' => '/[page/:page]',
							'constraints' => [
								'action'  => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'      => '[0-9]*', 
							],
							'defaults' => [
								'__NAMESPACE__' => 'Hr\Controller',
								'controller' => Controller\MasterController::class,
							],
						],
					],
				], 
			],		  
		],
	],	
	'view_manager' => [
        'template_path_stack' => [
            'hr' => __DIR__ . '/../view',
        ],
		'display_exceptions' => true,
    ],
];
