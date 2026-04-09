<?php
namespace Report;

use Laminas\Router\Http\Segment;

return [
    'router' => [ 
        'routes' =>[       
            'rep' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/rep[/:action][/:id]',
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
			'hrr' => [
				'type'    => Segment::class,
				'options' => [
						'route'       => '/hrr[/:action][/:id]',
						'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
						],        		
						'defaults' => [
							'controller' => Controller\GeneralreportController::class,
							'action'     => 'hrreport',
						],
				], 
			],     
			'sr' => [
				'type'    => Segment::class,
				'options' => [
						'route'       => '/senn[/:action][/:id]',
						'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
						],        		
						'defaults' => [
							'controller' => Controller\SenreportController::class,
							'action'     => 'sreport',
						],
				], 
			], 
			'rr' => [
				'type'    => Segment::class,
				'options' => [
						'route'       => '/results[/:action][/:id]',
						'constraints' => [
							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
							'id'     	 => '[a-zA-Z0-9_-]*',
						],        		
						'defaults' => [
							'controller' => Controller\ResultreportController::class,
							'action'     => 'rreport',
						],
				], 
			],      
			   
		],
	],	
	'view_manager' => [
        'template_path_stack' => [
            'report' => __DIR__ . '/../view',
        ],
    ],
];