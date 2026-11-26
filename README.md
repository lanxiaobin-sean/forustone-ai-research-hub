# For U Stone AI Research Hub

![Forustone AI Research Hub, an open-source WordPress plugin](docs/images/forustone-ai-research-hub-cover.jpg)

Turn a published WordPress article into a research prompt. Readers can check claims, compare options, or prepare questions to ask a supplier.

[Download the v0.3.10 WordPress ZIP](https://github.com/lanxiaobin-sean/forustone-ai-research-hub/releases/download/v0.3.10/forustone-ai-research-hub-v0.3.10.zip) · [Release notes](https://github.com/lanxiaobin-sean/forustone-ai-research-hub/releases/tag/v0.3.10)

## Install it on WordPress

Requires WordPress 5.7 or later and PHP 7.4 or later.

1. Download the installable ZIP above.
2. In the WordPress dashboard, open **Plugins → Add New Plugin → Upload Plugin**. Select the ZIP, then click **Install Now** and **Activate**.
3. Place the shortcode below in a **Shortcode** block in Gutenberg or a **Shortcode** widget in Elementor. In the Classic Editor, put it on its own line.
4. Open the published page while logged out and check that the hub appears.

~~~text
[forustone_ai_hub]
~~~

If an older ZIP was installed under a versioned directory, deactivate that copy before activating the new one.

## Use it on an article

1. Pick a research task.

   | Task | When to use it |
   | --- | --- |
   | **Verify Claims** | Check a technical or product claim against independent sources. |
   | **Compare** | Compare materials, products, or approaches for the same application. |
   | **Buyer Checklist** | Prepare specifications, documents, and questions to confirm before you request a quote. |

2. Choose **Copy Research Prompt** to review the text first, or open an AI platform from the hub.
3. Paste the prompt if the destination opens with an empty field. Review it before submitting and check important findings against the original sources.

![The plugin on a WordPress test article showing the research tasks and AI platform buttons](docs/images/research-hub-wordpress-demo.webp)

ChatGPT and Claude attempt to prefill the prompt when the encoded URL fits within 2,000 characters. For longer prompts, the plugin copies the full prompt and opens the platform. In ChatGPT, **Copy, open & paste** tells you what to do when the input field is empty. Google AI, Perplexity, DeepSeek, and Grok use copy and paste.

## Quick fixes

| What you see | What to try |
| --- | --- |
| The hub is missing | Check activation and the exact shortcode on the public page. The hub skips drafts, previews, private content, and password-protected posts. Clear the page cache after changing placement. |
| The new tab is blocked | Open your AI platform manually and paste the copied prompt. |
| The clipboard is blocked | Copy the prompt from the manual text field shown by the plugin. |
| The excerpt or references are missing | Check that PHP DOM is enabled and the content is saved in the editor. Without PHP DOM, the plugin uses the saved manual excerpt when available. |

## What is shared

The prompt can include the title, permalink, public author display name, publication date, up to 4,200 characters of saved content, and up to 15 distinct external references. It reads saved Gutenberg or Classic Editor content and supported static Elementor Heading and Text Editor widgets. Elementor widgets with dynamic text or visibility flags are skipped.

The plugin requires no AI API key and makes no background requests to AI services. When you open a prefilled destination, the prompt goes in the URL and may be saved in browser history. Use public, non-confidential content. Check your access rules on staging before adding the shortcode to membership or paywalled content.

## Support and license

[Report an issue](https://github.com/lanxiaobin-sean/forustone-ai-research-hub/issues) with your WordPress and PHP versions, editor, and steps to reproduce the problem.

GPL-2.0-or-later. See [LICENSE](LICENSE).
