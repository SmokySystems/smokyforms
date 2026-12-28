=== SmokyForms – Form Builder with Calculations ===
Contributors: smokysystems
Tags: form builder, contact form, calculator, calculated fields, quote form
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.6.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Form builder with free calculations, conditional logic, multi-page forms, file uploads and signatures. Quote and order forms, bookings, calculators.

== Description ==

SmokyForms is a form builder for WordPress where calculations are free. Most form plugins charge for calculated fields. In SmokyForms every calculation feature is part of the free plugin: live results, conditions, dates, price tables and all calculator templates.

You build a calculation by clicking: pick a field, an operator, another field, and the result updates in the form while your visitor fills it in. If you prefer, you can type the formula instead.

= Calculations =

* **Build by clicking.** Fields, operators, numbers and functions are buttons. The formula is shown with your field names, not codes.
* **Live result.** Visitors see the total change as they fill in the form. Choose decimals, and text before or after the result, such as $ or kg.
* **Values for choices.** Each choice of a dropdown, multiple choice or checkbox field can count as a number, for example its price. Ticked checkboxes are added up.
* **Conditions.** if … then … else, comparisons, and/or. For example: 10% discount over 100.
* **Dates.** Days between two dates, for nights of a stay or days of a rental.
* **Price tables.** A price for each answer, or for each combination of two answers, such as zone and parcel size.
* **Functions.** Round, round up, round down, smallest, largest, square root, power.
* **Repeating groups.** Add up a field over all rows, for example tickets for every person, or count the rows.
* **Calculations that use calculations.** Subtotal, discount and total as separate steps. A step can be hidden in the form and still appear in the email.
* **Checked on the server.** The result is calculated again when the form is sent, so a total changed in the browser never reaches your email.
* **Try it in the builder.** Enter sample answers and see the result before you publish.

= Forms =

* Drag and drop builder with field settings beside the form.
* Fields: single line text, paragraph, email, phone, website, number, dropdown, multiple choice, checkboxes, star rating, Net Promoter Score (0 to 10), Likert scale, ranking, slider, linked dropdowns, date, address, file upload, signature, repeating group, hidden field, consent checkbox, calculation, section heading, text block and page break.
* **Conditional logic.** Show or hide any field depending on other answers, calculation results included.
* **Multi-page forms.** Split a long form into steps with a progress bar; each step is checked before the next one opens.
* **File uploads.** Choose the file types, size and number of files. Files are linked in the email and can be attached.
* **Signature.** Visitors sign with a mouse, finger or pen; the signature is shown in the email.
* **Repeating groups.** Let visitors add rows, for example one row per guest or product.
* **Columns.** Make a field full width, one half, one third, two thirds, one quarter or three quarters wide, for up to four columns in a row. On a phone the columns stack.
* **Linked dropdowns.** Each dropdown shows only the choices that belong to the one before, for example country, then city. You write the choices as lines like "Germany > Berlin".
* **Quiz mode.** Mark the right choices, give points, set a pass mark and show the score, percentage, letter grade and a pass or fail message with the smart tags `{quiz_score}`, `{quiz_total}`, `{quiz_percent}`, `{quiz_grade}` and `{quiz_result}`.
* **Go to a different page after sending**, depending on an answer.
* **Google Analytics and Tag Manager events.** The events smokyforms_view, smokyforms_start, smokyforms_step, smokyforms_submit and smokyforms_error go to the gtag or dataLayer your page already has. Nothing is loaded from outside, and you can switch them off in the settings.
* Smart tags and HTML in emails and in the message after sending.
* Buttons follow your theme, or pick your own colours.
* Templates: contact form, quote request, order form, booking with nights, price table, BMI calculator, loan calculator, customer feedback, job application, event registration, Net Promoter Score survey, satisfaction survey, donation, newsletter signup, membership, consent form, testimonial, contest entry, gift certificate order, webinar registration, support request, course registration, project inquiry, sponsorship request, quiz and delivery location. All free.
* **Export and import forms.** Download one form or several as a .json file and import it on the same site or another site. Fields, logic, calculations, price tables and settings come along.
* **Import from other form plugins.** Move your forms from Calculated Fields Form, Contact Form 7, WPForms, Gravity Forms, Fluent Forms or Ninja Forms without paying for their export. Install Smoky Forms on the same site, tick the forms and import; calculations, conditions, choices with values and email settings are converted where possible, and a report lists what could not be carried over. WPForms and Gravity Forms export files work too.
* **Choices as pictures.** Show each choice of a multiple choice or checkbox field as a picture visitors tap.
* **Review answers.** A field that lists what the visitor filled in, before the form is sent.
* **Private forms.** Protect a form with a password, or let only logged-in users fill it in.
* **Translate your forms.** With Polylang or WPML the labels, help texts, choices, button and messages of a form show up as strings you can translate.
* **Preview a form.** Open any form on its own private page in your theme, from the Forms list or the form builder, before you put it on a page. Only you can see it, and search engines are told to stay away.
* Add a form with the SmokyForms block or the shortcode `[smokyforms id="123"]`.
* **Spam filter.** Blocked words, and Akismet if it is installed, stop unwanted messages before they are sent.
* Works without JavaScript too.

= Email =

* Notification to you for every entry, to one or more addresses, with a table of all answers.
* Confirmation email to the visitor.
* Smart tags: `{all_fields}`, `{form_title}`, `{site_name}`, `{date}`, `{page_url}`, `{visitor_country}` (when your host or CDN tells it) and `{field:ID}` for one answer.
* **Built-in SMTP.** Send through the SMTP account of your email provider so emails do not land in spam. No separate SMTP plugin needed. Test email included.
* **No lost entries.** The free version emails every entry to you and does not save it (SmokyForms Pro, coming soon, saves all entries with search and CSV export). If a notification email fails, the entry is kept for a number of days you choose, and you can read it or send it again.

= Uploaded files =

Files and signatures are saved in the folder `wp-content/uploads/smokyforms` with long random folder names, so their links cannot be guessed. Directory listing and scripts are switched off in that folder, and only file types that WordPress allows can be uploaded. You can have them deleted automatically after a number of days under SmokyForms > Settings.

= Spam protection =

* Hidden trap field and a time check on every form.
* Optional math question (no account or outside service) and Google reCAPTCHA v2 or hCaptcha, alone or together.
* At most 10 submissions per minute per visitor and form.

= Light and fast =

* The form's CSS and JavaScript load only on pages that show a form.
* No jQuery on the front end.
* The calculation script loads only for forms with a calculation field.
* Layout styles only: the form uses your theme's fonts, colours and field styles.

= Your language =

English by default, the plugin follows the language of your site or, with Polylang or WPML, of each page. Complete translations into 129 languages are included, so there is nothing to install. Translators are welcome on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/smokyforms/).

= Support =

Support is given in the WordPress.org forum, in English.

== External services ==

SmokyForms works without any outside service. Only when you switch on a CAPTCHA under SmokyForms > Settings does it use the service you chose:

* **Google reCAPTCHA v2.** The widget is loaded from www.google.com, and the answer token and IP address are sent to Google to check it. [Terms](https://policies.google.com/terms), [Privacy policy](https://policies.google.com/privacy).
* **hCaptcha.** The widget is loaded from js.hcaptcha.com, and the answer token and IP address are sent to hCaptcha to check it. [Terms](https://www.hcaptcha.com/terms), [Privacy policy](https://www.hcaptcha.com/privacy).

When you use the SMTP settings, emails are sent through the email server you enter there.

== Installation ==

1. Install SmokyForms from Plugins > Add New, or upload the zip under Plugins > Add New > Upload Plugin, and activate it.
2. Go to SmokyForms > Add New Form and pick a template or start with an empty form.
3. Save the form and add it to a page with the SmokyForms block or the shortcode shown in the builder.
4. Optional: set up SMTP under SmokyForms > Settings > Email sending, and a CAPTCHA under SmokyForms > Settings.

== Frequently Asked Questions ==

= Are calculations really free? =

Yes. Every calculation feature, including conditions, dates, price tables and all calculator templates, is in the free plugin.

= Do I need to write formulas? =

No. You click fields, operators and functions, and the builder writes the formula. If you like formulas, you can type them too.

= Where are the entries saved? =

The free version of SmokyForms sends every entry to you by email and does not save entries in your database; SmokyForms Pro (coming soon) saves them in your dashboard with search and CSV export. Only when a notification email fails is the entry kept, under SmokyForms > Undelivered, so it is not lost.

= My notification emails do not arrive. =

Set up the SMTP account of your email provider under SmokyForms > Settings > Email sending and send a test email. Entries whose email failed are waiting under SmokyForms > Undelivered, where you can send them again.

= I already use an SMTP plugin. =

Then SmokyForms leaves email sending to it and its own SMTP settings are not used.

= Where are uploaded files saved? =

In `wp-content/uploads/smokyforms`, in folders with random names. The notification email links to them and can attach them. Under SmokyForms > Settings you can have them deleted after a number of days.

= Can a visitor change the total in the browser? =

No. The calculations are done again on the server when the form is sent, and only that result is emailed.

= Does it work with my theme and page builder? =

The form uses your theme's styles. You can add it with the block, or with the shortcode in any page builder that supports shortcodes.

== Screenshots ==

1. Building a calculation by clicking.
2. A quote form with a live price.
3. Templates, calculators included.
4. Price table for prices by zone and parcel size.
5. Email sending (SMTP) settings.

== Changelog ==

= 0.6.9 =
* Forms and settings can now be saved on servers with a strict firewall (ModSecurity). Before, the firewall could answer "403 Forbidden" when a text contained HTML or certain words.

= 0.6.8 =
* Complete translations into 12 more languages: Balochi, Dzongkha, Hazaragi, Kabyle, Luganda, Nigerian Pidgin, Rohingya, Sakha, Saraiki, Sindhi, Tahitian and Tibetan. 129 languages are complete.

= 0.6.7 =
* Complete translations into 34 more languages: Afrikaans, Amharic, Aragonese, Assamese, Burmese, Cebuano, Central Kurdish, Esperanto, Faroese, Frisian, Friulian, Gujarati, Javanese, Kannada, Khmer, Kurmanji, Kyrgyz, Lao, Lower Sorbian, Malayalam, Marathi, Nepali, Occitan, Pashto, Punjabi, Scottish Gaelic, Silesian, Sinhala, South Azerbaijani, Tatar, Telugu, Upper Sorbian, Uyghur and Welsh. 117 languages are complete.

= 0.6.6 =
* The admin screens, the form builder and the templates are now also completely translated into Persian, Thai, Malay, Bengali, Urdu, Azerbaijani, Kazakh, Uzbek, Georgian, Armenian, Albanian, Bosnian, Macedonian, Belarusian, Galician, Basque, Mongolian, Tamil, Swahili and Tagalog. 83 languages are complete.
* Sites with several languages: the messages after sending a form now also follow the page when WordPress itself has no language files for that language.

= 0.6.5 =
* Everything your visitors see (labels, buttons, messages, emails) is now also available in Persian, Thai, Malay, Bengali, Urdu, Azerbaijani, Kazakh, Uzbek, Georgian, Armenian, Albanian, Bosnian, Macedonian, Belarusian, Galician, Basque, Mongolian, Tamil, Swahili and Tagalog. The admin screens in these languages follow.

= 0.6.4 =
* The translations are part of the plugin again: on a site in one of the 63 included languages every text appears in that language right away, with nothing else to install.
* On sites with several languages (Polylang, WPML) the messages after sending a form are in the language of the page.

= 0.6.3 =
* The plugin page now lists every feature: columns, linked dropdowns, quiz mode, going to a different page depending on an answer, the Analytics and Tag Manager events and the visitor country smart tag. The template list is complete (26 templates).

= 0.6.2 =
* Posted data is now reduced to the keys the plugin reads and sanitized before it reaches any filter, for the REST request and for submissions without JavaScript. The uploaded files are cast and sanitized the same way.
* The SMTP settings are read key by key instead of from the whole POST.

= 0.6.1 =
* The daily clean-up of uploaded files now finds the random upload folders, so "Delete uploaded files after" works again.
* Submission without JavaScript: a logged-in visitor is only recognised with a valid nonce; otherwise the visitor is treated as logged out.

= 0.6.0 =
* Columns: fields can now be one half, one third, two thirds, one quarter or three quarters wide, so forms can have up to four columns.
* New field "Linked dropdowns": each dropdown shows only the choices that belong to the one before (for example country, then city). You write the choices as lines like "Germany > Berlin".
* Quiz mode: mark the right choices, give points, set a pass mark and show the score, the percentage, a letter grade and a pass or fail message with the new smart tags {quiz_score}, {quiz_total}, {quiz_percent}, {quiz_grade} and {quiz_result}.
* Google Analytics and Google Tag Manager events (smokyforms_view, smokyforms_start, smokyforms_step, smokyforms_submit, smokyforms_error). Nothing is loaded and no data goes anywhere else; the events go to the gtag or dataLayer that your page already has. Can be switched off in the settings.
* 14 new templates: donation, newsletter signup, membership application, consent form, testimonial, contest entry, gift certificate order, webinar registration, support request, course registration, project inquiry, sponsorship request, quiz and delivery location.

= 0.5.2 =
* Plugin Check warnings fixed (prepared table name in the Ninja Forms importer).

= 0.5.1 =
* Uploaded files and signatures are kept in one random folder each, with an empty index file, so folders cannot be listed.
* Two messages now use the plugin's own translations.

= 0.5.0 =
* Go to a different page after sending, depending on an answer (form settings).
* New "Slider" field.
* New smart tag {visitor_country} (when your host or CDN tells the country).
* The Contact Form 7 importer now converts Conditional Fields, star ratings and sliders.

= 0.4.0 =
* Choices as pictures: add a picture to each choice of a multiple choice or checkbox field.
* Password-protected forms and forms only logged-in users can fill in.
* Blocked words and Akismet check for text answers (Settings).
* New "Review answers" field that lists the answers before the form is sent.
* Form texts can be translated with Polylang or WPML (labels, help, choices, button and message).

= 0.3.9 =
* New screen SmokyForms > Import: move forms from Calculated Fields Form, Contact Form 7, WPForms, Gravity Forms, Fluent Forms and Ninja Forms, including calculations and conditions. A report shows what could not be converted.

= 0.3.8 =
* Template cards on the Add New Form screen show a small preview of the form and no longer leave a gap under the title.

= 0.3.7 =
* Internal rename in the upload code so code checkers no longer mistake a method for a database call.

= 0.3.6 =
* Database queries on the undelivered-submissions table use prepared identifiers.
* Cloudflare Turnstile is no longer offered; the math question, Google reCAPTCHA v2 and hCaptcha remain.
* Smaller IIS protection file for the upload folder.

= 0.3.5 =
* Uploaded files and signatures are saved under random names, so they cannot be found by guessing a file name even on servers that ignore the .htaccess file. Links in emails still download the file under its original name.
* The rule that shows fields hidden by logic when JavaScript is off is now part of the main stylesheet.

= 0.3.4 =
* Add-ons can check a single field of a form (`form.smokyformsCheck`).

= 0.3.3 =
* Add-ons can add to a form when it is shown (`smokyforms_render`). SmokyForms Pro uses it for "Save and continue later".

= 0.3.2 =
* New fields: Net Promoter Score (0 to 10), Likert scale (statements and answers you choose), ranking (visitors put items in order with arrow buttons) and address (street, apartment, city, state, ZIP and country; each part except the street can be switched off).
* Two new templates: Net Promoter Score survey and Satisfaction survey.

= 0.3.1 =
* New: View opens a private preview of a form on your site, from the form list and the builder.
* Add-ons can close a form and refuse a submission with their own message.

= 0.3.0 =
* Export and import forms: Export a single form from the Forms list, or select several and export them in one .json file. Import the file on this or another site under Forms; imported forms are added as new forms and nothing is overwritten.

= 0.2.9 =
* SMTP settings belong to SmokyForms alone: enter them under SmokyForms > Settings > Email sending. Other plugins' email settings are no longer shared. The password constant is now `SMOKYFORMS_SMTP_PASSWORD`.

= 0.2.8 =
* Uploaded files and signatures are saved with WordPress' own upload functions and can only be opened through signed links.
* Button colours are added with WordPress' inline style function.
* Translations are delivered through translate.wordpress.org.

= 0.2.7 =
* New menu icon.
* Add-ons can now decide how long uploaded files are kept.

= 0.2.6 =
* Error messages from the formula parser are escaped, as the plugin directory checks require.

= 0.2.5 =
* New: a simple math question (such as 7 + 4) as spam protection. It needs no account, key or outside service, and works alone or together with a CAPTCHA. Switch it on under SmokyForms > Settings.

= 0.2.4 =
* Updates show up straight away on sites that strip the version number from script and style addresses (before, the browser could keep the old files).
* The form builder no longer says there are unsaved changes just because the settings tab was opened.

= 0.2.3 =
* Smart tags are picked from a tag icon next to each email and message setting.
* The message after sending and the email messages have a Visual / Code editor.

= 0.2.2 =
* More smart tags: unique value (a reference number for each entry), form ID, date in your own format, page ID, address parameters, referring page, page author, logged-in user details and login/logout/registration addresses.
* The unique value, page and visitor details stay the same in every email, in the message after sending and when an undelivered entry is sent again.

= 0.2.1 =
* Smart tags for email recipients, subjects and messages: pick fields and site details from a list.
* HTML in the message after sending and in the email messages.
* Optional form title and description above the form (block option or shortcode `title="yes" description="yes"`).
* Button colours per form; by default buttons follow the theme.
* "Go to this page after sending" suggests the pages of your site.
* The block preview in the editor now looks like the page.

= 0.2.0 =
* Conditional logic: show or hide fields depending on other answers.
* Multi-page forms with a progress bar.
* New fields: star rating, file upload, signature, repeating group and page break.
* Calculations can count rows and add up a field over the rows of a repeating group.
* New templates: customer feedback, job application, event registration.

= 0.1.0 =
* First release: drag and drop form builder, calculations (click to build, conditions, dates, price tables, templates), notification and confirmation emails, built-in SMTP, undelivered entries kept, spam protection, block and shortcode, 63 languages.
