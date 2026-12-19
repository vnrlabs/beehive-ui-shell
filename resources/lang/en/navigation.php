<?php

declare(strict_types=1);

return [
    'administration' => 'Administration',
    'invalid_area' => 'Use the public or admin navigation area.',
    'invalid_item' => 'Use a namespaced navigation key and label, a valid area and section, and a finite priority.',
    'invalid_contributor' => 'Tagged navigation contributors must implement NavigationContributor.',
    'duplicate_key' => 'Navigation item keys must be unique across contributors.',
    'unknown_route' => 'A navigation route is missing. Register the named route before composing the menu.',
    'unknown_parent' => 'A navigation parent is missing. Check the key and the package that provides it.',
    'cross_area_parent' => 'Navigation items must share their parent’s area.',
    'cycle' => 'Navigation parents cannot create a cycle.',
];
