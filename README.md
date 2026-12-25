# Media Alt Review

A read-only WP-CLI command for an editorial handoff after a WordPress migration. It gives the editor a list of image attachments to review, including a direct link to each edit screen.

## Run a review

Download the ZIP, install it as a WordPress plugin, and activate it on a site with WP-CLI and PHP 7.4+. From the WordPress directory run

```sh
wp media-alt review
wp media-alt review --format=csv > review.csv
wp media-alt review --format=json --batch=250 > review.json
```

Keep exported reports outside the public web root. They can contain unpublished media titles.

| Example ID | Status | Meaning |
| --- | --- | --- |
| 142 | absent | No alt metadata was found |
| 318 | blank | Empty text, spaces or zero-width spaces |
| 521 | invalid | Unexpected metadata type |

An empty alt attribute can be appropriate for a decorative image. Check the page where an image appears before changing anything. This report reads the first attachment metadata value. It cannot see overrides inside individual blocks, assess writing quality or certify accessibility.

## Implementation

The command reads image attachments with inherited status in ascending ID order, primes metadata per batch and collects the findings for WP-CLI formatting. The default batch is 100 and the maximum is 500. Output rows and WordPress caches still consume memory as the library grows. CSV titles beginning with formula operators get a leading apostrophe.

## Verify

Run `php tests/run.php` for classification and CSV tests. On staging, compare reports with batch sizes 1 and 100 on the same unchanged data. Set one image description, rerun the command and confirm only that image drops out.
