<?php
namespace Sen;

use Laminas\Router\Http\Segment;

return [
    'router' => [ 
        'routes' =>[       
            'senmaster' => [
            		'type'    => Segment::class,
            		'options'   => [
						'route'       => '/senmaster[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],  
						'defaults' => [
							'controller' => Controller\MasterController::class,
							'action'     => 'question',
						],
					],
				], 
			'sen' => [
				'type'    => Segment::class,
				'options' => [
						'route'       => '/sen[/:action][/:id]',
						'constraints' => [
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
						],        		
						'defaults' => [
								'controller' => Controller\SenController::class,
								'action'     => 'sen',
						],
				], 
				],     
		],
	],	
	'view_manager' => [
        'template_path_stack' => [
            'album' => __DIR__ . '/../view',
        ],
    ],
];