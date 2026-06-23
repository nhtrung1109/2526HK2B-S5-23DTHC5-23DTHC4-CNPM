import base64; data=open(r"C:\laragon\www\Smartpharmacy\_tmp_header.b64").read(); open(r"C:\laragon\www\Smartpharmacy\admin_header.php","wb").write(base64.b64decode(data)); print("done")
