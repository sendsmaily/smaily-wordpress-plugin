# Smaily Blocks

## Caveats

1. Supporting WP < 6.6

The blocks build with `@wordpress/scripts` 37, whose output loads JSX through the `react-jsx-runtime` script, which WordPress added in 6.6 (the plugin's minimum). An older WordPress needs `@wordpress/scripts` 27.

2. Supporting WP < 6.1

The `render` property in the `block.json` file was introduced [in WP 6.1](https://make.wordpress.org/core/2022/10/12/block-api-changes-in-wordpress-6-1/). Use `render_callback` instead.
