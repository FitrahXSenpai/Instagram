<?php

// Read the JSON data from files
$followingData = json_decode(file_get_contents('following.json'), true);
$followersData = json_decode(file_get_contents('followers.json'), true);

// Extract usernames from followers into a fast lookup set (array keys act as a set in PHP)
$followersSet = [];
foreach ($followersData as $follower) {
    $username = $follower['string_list_data'][0]['value'];
    $followersSet[$username] = true;
}

// Prepare lists for good people and not followed back
$FollowedBack = [];
$notFollowedBack = [];

// Check if each following is in the followers set
foreach ($followingData['relationships_following'] as $following) {
    $username = $following['string_list_data'][0]['value'];
    if (isset($followersSet[$username])) {
        $FollowedBack[] = $username;
    } else {
        $notFollowedBack[] = $username;
    }
}

// Display the results
echo "Followed Back :\n";
print_r($FollowedBack);

echo "\nNot Followed Back :\n";
print_r($notFollowedBack);

?>