<?php

namespace portalium\user;

class Module extends \portalium\base\Module
{
    const EVENT_USER_CREATE = 'user-create';
    const EVENT_USER_UPDATE = 'user-update';
    const EVENT_USER_GROUP_ADD = 'user-group-add';
    const EVENT_USER_GROUP_REMOVE = 'user-group-remove';
    const EVENT_USER_DELETE = 'user-delete';
    const EVENT_USER_DELETE_BEFORE = 'user-delete-before';
    public const EVENT_USER_ANONYMIZE_BEFORE = 'user-anonymize-before';

    public static $description = 'User Management Module';
    public static $name = 'User';

    public $apiRules = [
        [
            'class' => 'yii\rest\UrlRule',
            'controller' => [
                'user/users',
                'user/group',
            ],

            'extraPatterns' => 
            [
                'GET search-username' => 'search-username',
                'GET search_username' => 'search-username',
                'GET searchUsername' => 'search-username',
            ],

            'pluralize' => false
        ],

    ];

    public static $tablePrefix = 'user_';
    public function getMenuItems(){
        $menuItems = [
            [
                [
                    'menu' => 'web',
                    'type' => 'action',
                    'route' => '/user/default/index',
                ],
                [
                    'menu' => 'web',
                    'type' => 'action',
                    'route' => '/user/group/index',
                ]
            ],
        ];
        return $menuItems;
    }

    public static function moduleInit()
    {
        self::registerTranslation('user','@portalium/user/messages',[
            'user' => 'user.php',
        ]);
    }

    public static function t($message, array $params = [])
    {
        return parent::coreT('user', $message, $params);
    }
}
