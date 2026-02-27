Log in to Moodle using URL after inform username and password.
=========================================

The auth_url plugin is a custom authentication plugin for Moodle designed to support external login flows, especially in PWA (Progressive Web App) and mobile-integrated environments.

This plugin receives the user’s username and password as input and returns an authentication URL. When the user is redirected to this URL, Moodle automatically authenticates the session and grants access to the platform without requiring the user to log in again manually.

This approach is particularly useful for applications that implement a native login screen outside of Moodle. In this scenario, the user enters their credentials in the app’s custom interface, and the application then redirects them to an embedded browser (or in-app webview) using the generated authentication URL. As a result, the user arrives in Moodle already authenticated.

A key advantage of this architecture is that the login process happens first within the native application layer. This makes it possible to associate the Moodle user ID with the device ID before redirecting the user into Moodle. With this association in place, the system can support features such as push notifications, allowing targeted communication between the platform and authenticated users on their devices.

Installation
------------

**First way**

- Clone this repository into the folder auth.
- Access the notification area in moodle and install

**Second way**

- Download this repository
- Extract the content
- Put the folder into the folder auth of your moodle
- Access the notification area in moodle and install

Using
-----
1. Install the plugin as usual.
2. Enable the url authentication plugin (Site administration -> Plugins -> Authentication and then enable User key).
3. Configure the plugin. Set required Mapping field, User key life time, IP restriction and Logout redirect URL.
4. Enable and configure just installed plugin. Set required Mapping field, User key life time, IP restriction and Logout redirect URL.
5. Enable web service advance feature (Admin > Advanced features), more info http://docs.moodle.org/en/Web_services
6. Enable one of the supported protocols (Admin > Plugins > Web services > Manage protocols)
7. Create a token for a specific user and for the service 'User key authentication web service' (Admin > Plugins > Web services > Manage tokens)
8. Make sure that the "web service" user has 'auth/url:generatekey' capability.
9. Authorise the "web service" user: Admin > Plugins > Web services > External services, select 'Authorised users' for the web service, and add the user.
10. Configure your external application to make a web call to get login URL.
11. Redirect your users to this URL to be logged in to Moodle.

Developed and maintained by
===========================
Willian Mano
- Zend Certified PHP Engineer - ZEND028770
- Certified Scrum Master - 000570341
- iMasters Certified Professional - PHP - Good Practices - 1076

Moodle profile: https://moodle.org/user/profile.php?id=968235

Linkedin: https://www.linkedin.com/in/willianmano