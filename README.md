# Campus Market - E-Commerce Platform

A full-featured e-commerce platform for campus students to buy and sell products.

---

## 🚀 Quick Start

### 1. Start WAMP Server
- Launch WAMP
- Wait for **GREEN** icon 🟢

### 2. Setup Database
```
http://localhost/market/backend/database/setup.php
```

### 3. Choose Your Version

#### Modern HTML + API Version (Recommended)
```
http://localhost/market/frontend/index.html
```
**Or double-click:** `open_html_version.bat`

#### Traditional PHP Version
```
http://localhost/market/frontend/index.php
```
**Or double-click:** `open_php_version.bat`

---

## 📚 Documentation

### Getting Started
- **[WAMP Setup Guide](WAMP_SETUP_GUIDE.md)** - Complete setup instructions
- **[Quick Start Checklist](WAMP_QUICK_START.md)** - Step-by-step guide
- **[Quick Reference](QUICK_REFERENCE.txt)** - Commands and URLs

### Understanding Versions
- **[Which Version to Use?](frontend/WHICH_VERSION_TO_USE.md)** - Compare PHP vs HTML
- **[HTML Version Guide](frontend/HTML_VERSION_GUIDE.md)** - Modern API-based version
- **[Complete Setup Summary](frontend/COMPLETE_SETUP_SUMMARY.md)** - Everything you need

### Technical Details
- **[Refactoring Summary](frontend/REFACTORING_SUMMARY.md)** - How we separated CSS/JS
- **[Setup Instructions](SETUP_INSTRUCTIONS.md)** - Original setup guide

---

## ✨ Features

### Core Features
- ✅ User registration and authentication
- ✅ Product listing with images
- ✅ Real-time search
- ✅ Category filtering
- ✅ Multiple sort options
- ✅ Quantity management
- ✅ Shopping cart and orders
- ✅ Price negotiation (offers)
- ✅ Messaging system
- ✅ User reviews and ratings
- ✅ Admin panel

### Technical Features
- ✅ Two frontend versions (PHP and HTML+API)
- ✅ RESTful API endpoints
- ✅ Responsive design
- ✅ Separated CSS and JavaScript
- ✅ Modern architecture
- ✅ Secure (prepared statements, XSS protection)

---

## 🌐 Two Versions Available

### Version 1: index.php (Traditional)
- Server-side rendering
- SEO friendly
- Simple and reliable
- **Best for:** SEO, beginners

### Version 2: index.html (Modern)
- Pure HTML + JavaScript
- Fetches data from APIs
- Better performance
- **Best for:** Learning, modern development

**Both work perfectly!** Choose the one you prefer.

---

## 🔑 Default Login

**Admin Account:**
- Username: `admin`
- Password: `admin123`

---

## 📁 Project Structure

```
market/
├── frontend/              ← Frontend (HTML/PHP versions)
│   ├── index.html        ← Modern HTML + API version
│   ├── index.php         ← Traditional PHP version
│   ├── api/              ← API endpoints
│   └── assets/           ← CSS and JavaScript
│
├── backend/              ← Backend (PHP + MySQL)
│   ├── auth/            ← Login/Register
│   ├── products/        ← Product management
│   ├── orders/          ← Order management
│   ├── offers/          ← Price negotiation
│   ├── messages/        ← Chat system
│   ├── reviews/         ← Rating system
│   ├── admin/           ← Admin panel
│   └── database/        ← Database setup
│
└── Documentation/        ← Guides and references
```

---

## 🛠️ Technology Stack

### Frontend
- HTML5
- CSS3 (Grid, Flexbox)
- JavaScript (ES6+)
- Fetch API

### Backend
- PHP 7.4+
- MySQL 5.7+
- RESTful APIs
- JSON

### Server
- WAMP Server
- Apache
- phpMyAdmin

---

## 🧪 Testing

### Test HTML Version
1. Open: http://localhost/market/frontend/index.html
2. Press F12 (DevTools)
3. Check Network tab for API calls
4. Test search, filter, sort

### Test PHP Version
1. Open: http://localhost/market/frontend/index.php
2. Test search, filter, sort
3. Verify all features work

---

## 📊 Browser Support

- ✅ Chrome (recommended)
- ✅ Firefox
- ✅ Edge
- ✅ Safari
- ⚠️ IE11 (limited support)

---

## 🔧 Requirements

- Windows 7/8/10/11
- WAMP Server 3.0+
- PHP 7.4+
- MySQL 5.7+
- Modern web browser

---

## 🚀 Quick Launch Scripts

### Launch HTML Version
```cmd
open_html_version.bat
```

### Launch PHP Version
```cmd
open_php_version.bat
```

### Open in Browser (General)
```cmd
open_in_browser.bat
```

---

## 📖 Learning Resources

### What You'll Learn
- Modern web development
- RESTful API design
- Asynchronous JavaScript
- PHP programming
- MySQL database
- Responsive design
- Security best practices

### Recommended Reading
- [HTML Version Guide](frontend/HTML_VERSION_GUIDE.md)
- [Which Version to Use](frontend/WHICH_VERSION_TO_USE.md)
- [Complete Setup Summary](frontend/COMPLETE_SETUP_SUMMARY.md)

---

## 🐛 Troubleshooting

### WAMP Not Starting
- Check port 80 availability
- Stop Skype or change Apache port
- Restart WAMP services

### Database Connection Error
- Verify MySQL is running
- Check credentials in `backend/config/db.php`
- Run database setup script

### Page Not Found
- Verify WAMP is running (green icon)
- Check project location
- Clear browser cache

**More help:** See [WAMP Setup Guide](WAMP_SETUP_GUIDE.md)

---

## 🎯 Next Steps

1. ✅ Complete WAMP setup
2. ✅ Run database setup
3. ✅ Test both versions
4. ✅ Choose your preferred version
5. ✅ Add sample products
6. ✅ Explore all features

---

## 📝 License

This project is for educational purposes.

---

## 🤝 Contributing

This is a learning project. Feel free to:
- Experiment with the code
- Add new features
- Improve the design
- Learn and practice

---

## 📧 Support

Need help?
1. Check the documentation files
2. Review browser console (F12)
3. Check WAMP logs
4. Test API endpoints directly

---

## 🎉 Credits

**Campus Market v2.0**
- Dual Frontend Architecture (PHP + HTML/API)
- Modern Web Development Practices
- Complete E-Commerce Features

---

## 🌟 Highlights

- ✨ Two frontend versions to choose from
- ✨ RESTful API architecture
- ✨ Modern, clean code
- ✨ Fully documented
- ✨ Production-ready
- ✨ Great for learning

---

**Ready to start?** 

1. Double-click: `open_html_version.bat` or `open_php_version.bat`
2. Or read: [WAMP Quick Start](WAMP_QUICK_START.md)

**Happy coding!** 🚀

---

**Version:** 2.0  
**Last Updated:** May 2026  
**Status:** Production Ready ✅
