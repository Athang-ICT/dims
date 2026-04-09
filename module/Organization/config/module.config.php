<?php
namespace Organization;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(
			'org' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/org[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\IndexController::class,
						'action'        => 'index',
					),
				),
			),
	
			'ef' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/ef[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\EquipfurnitureController::class,
						'action'        => 'equipment',
					),
				),
			),
			'im' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/im[/:action][/:id]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\InmasterController::class,
						'action'        => 'equipmentm',
					),
				),
			),
			'fac' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/fac[/:action][/:id]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\FacilityController::class,
						'action'        => 'financial',
					),
				),
			),
			
		),
	),	
	'view_manager' => [
        'template_path_stack' => [
            __DIR__ . '/../view/',
        ],
		'display_exceptions' => true,
    ],
);