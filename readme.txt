=== SiteLumi – AI Chatbot for Your Website ===
Contributors: sitelumi
Tags: ai chatbot, chatbot, website chatbot, customer support, lead generation
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an AI chatbot trained on your own website. It answers visitors from your pages, in your brand, and hands over to your team.

== Description ==

SiteLumi turns your website into an AI chatbot. It reads the pages you choose, answers visitors from that content in your brand, and says so when the answer is not on your site instead of guessing. When a visitor needs a person, your team takes over from the inbox.

This plugin adds your SiteLumi chatbot to every page of your WordPress site. You do not edit theme files or paste code into the footer.

**What SiteLumi does**

* Learns from your website address: it reads your pages, so you do not type answers in by hand.
* Answers only from your content, and says when it does not know.
* Matches your site: colours, fonts and corners are read from your site, and the chat window matches.
* Collects leads in the chat (name and email), marks how ready each one looks to buy, and alerts you by email, Slack or webhook.
* Lets you take over any conversation from your inbox, then hand it back to the AI.

**This plugin**

* One settings screen: paste your install script (or just the chatbot key) and save.
* Loads one small script on your public pages. Nothing is added to the admin area.
* Switch the chatbot off at any time without losing your settings.

A SiteLumi account is needed. The free plan covers one chatbot, up to 50 pages and 100 visitor messages a month. Paid plans add more, with a 14-day free trial.

== External services ==

This plugin connects your site to SiteLumi, a service run by the plugin author at https://getsitelumi.com.

* **What it is used for:** showing the chatbot and answering your visitors' questions.
* **What is sent, and when:** when a visitor opens a page on your site, their browser loads the chatbot script from https://getsitelumi.com/widget.js. If the visitor opens the chat, the messages they type, and any name or email they choose to give, are sent to SiteLumi to produce answers and to pass to you. SiteLumi stores a first-party identifier in the visitor's browser to recognise a returning visit.
* **What this plugin itself sends:** nothing. It only adds the script tag. Your chatbot key is stored in your WordPress options.
* **Terms of service:** https://getsitelumi.com/terms
* **Privacy policy:** https://getsitelumi.com/privacy

The plugin adds suggested text for your own privacy policy under Settings → Privacy.

== Installation ==

1. Install and activate the plugin from the Plugins screen.
2. Create a free account at https://getsitelumi.com and set up your chatbot.
3. In your SiteLumi dashboard, copy the chatbot's install script.
4. In WordPress, go to Settings → SiteLumi, paste the script and click Save.

== Frequently Asked Questions ==

= Do I need a SiteLumi account? =

Yes. The chatbot is created and managed at https://getsitelumi.com. The free plan is enough to try it.

= Where do I find the install script? =

Sign in to your SiteLumi dashboard, open your chatbot and copy the install script. You can also paste only the chatbot key.

= The chatbot does not appear. What should I check? =

Check that the chatbot is switched on under Settings → SiteLumi. If you use a caching or speed plugin that delays or combines scripts (for example WP Rocket, Autoptimize or LiteSpeed), exclude widget.js from it. Also make sure the website address you added in SiteLumi matches this site, because each chatbot only runs on its own domain.

= Does it work with page builders and WooCommerce? =

The script loads on every front-end page, so yes. Pages that do not use your theme's footer may not show it.

= Can I hide it on some pages? =

Not in this version. Use the on and off switch to hide it everywhere.

= Does the plugin slow my site down? =

The script loads asynchronously, after the page content, from SiteLumi's servers.

== Screenshots ==

1. The settings screen: paste your install script, switch the chatbot on or off, or remove it.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
