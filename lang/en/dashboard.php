<?php

return [
    'video' => [
        'id' => 'Bunny Stream video id',
        'duration' => 'Video length (seconds)',
        'duration_help' => 'Filled from Bunny after saving, once the video has finished encoding.',
    ],
    'delete_blocked' => [
        'title' => 'Not deleted',
        'body' => 'This is still used somewhere else. Remove it from there first.',
        'bulk' => '{1} 1 item was not deleted because it is still used somewhere else.|[2,*] :count items were not deleted because they are still used somewhere else.',
    ],
];
