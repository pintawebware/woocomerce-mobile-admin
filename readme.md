# Security fix (2.1.1, December 2026)

Version 2.1.1 fixes security issues in the mobile API: any WordPress account (including a shop customer) could log in to the
admin API, SQL injection in the order / client / product filters and the delivery address update, and unauthenticated
device-token endpoints. **Update every installation** with `woocommerce-mobile-admin-api.zip` from this repository.
Tokens of administrators and shop managers keep working; tokens obtained by other accounts stop working.
Push notifications need the Pinta push-service key: define `WMA_PINTA_API_KEY` in `wp-config.php` (contact Pinta Web Ware).

﻿# Installation Instructions:

1. Download plugin from github by [link](https://github.com/pintawebware/woocomerce-mobile-admin/releases/download/2.0/woocommerce-mobile-admin-api.zip)

2. Enter admin panel on your site and go to “Plugins” -> “Add new”
![2 step](https://raw.githubusercontent.com/pintawebware/woocomerce-mobile-admin/master/Images/1.jpg)

3. Press “Upload Plugin” and choose file on your computer
![3 step](https://raw.githubusercontent.com/pintawebware/woocomerce-mobile-admin/master/Images/2.jpg)

4. Then press “Install now” button
![4 step](https://raw.githubusercontent.com/pintawebware/woocomerce-mobile-admin/master/Images/3.jpg)

5. After installation process is finished press “Activate plugin”, and after that installation is complete.
![5 step](https://raw.githubusercontent.com/pintawebware/woocomerce-mobile-admin/master/Images/4.jpg)

6. Congratulations, the installation of the plugin is completed.
You can download application for your smartphone using links below:
[iOS](https://itunes.apple.com/ua/app/woocommerce-mobile-admin/id1232236943?mt=8)
[Android](https://play.google.com/store/apps/details?id=com.pinta.forwoocommerce)