<?php

return [
    'video' => [
        'label' => 'Video',
        'source' => 'Video source',
        'sources' => [
            'upload' => 'Upload a file',
            'link' => 'Link a file from Bunny',
        ],
        'file' => 'Video file',
        'file_help' => 'MP4, MOV or WebM, up to 512 MB.',
        'path' => 'File path or URL',
        'path_help' => 'Upload the file in Bunny first, then paste its path (like videos/koshari.mp4) or its full URL.',
        'not_a_video' => 'This file is not a video. Accepted formats: MP4, MOV or WebM.',
        'not_found' => 'There is no file at this path.',
        'duration' => 'Video length (seconds)',
        'duration_help' => 'Worked out from the file.',
    ],
    'delete_blocked' => [
        'title' => 'Not deleted',
        'body' => 'This is still used somewhere else. Remove it from there first.',
        'bulk' => '{1} 1 item was not deleted because it is still used somewhere else.|[2,*] :count items were not deleted because they are still used somewhere else.',
    ],
    'admin' => [
        'singular' => 'Admin',
        'plural' => 'Admins',
        'navigation_group' => 'Administration',
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'password' => 'Password',
            'password_help' => 'Leave empty to keep the current password.',
            'roles' => 'Roles',
            'roles_own_help' => 'You can\'t change your own roles. Another super admin can.',
            'created_at' => 'Created',
        ],
    ],
];
