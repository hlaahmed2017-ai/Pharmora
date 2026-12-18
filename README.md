# 💊 Pharmora
### Smart Pharmacy Finder & Medication Assistance System

**Pharmora** is a web-based platform designed to make finding medicines and nearby pharmacies easier and more convenient. It helps users search for medicines, discover nearby pharmacies based on their current location, and explore pharmacy locations through an interactive map.

---

## 🌿 About The Project

Finding a specific medicine or a nearby pharmacy can sometimes be time-consuming.

Pharmora aims to simplify this process by providing a centralized platform where customers can search for medicines and explore pharmacies around them.

The system combines medicine search functionality, location-based pharmacy discovery, and an interactive map to improve the pharmacy search experience.

---

## ✨ Features

### 👤 Customer Features
- **User Authentication:** Register and log in to access the customer dashboard.
- **Medicine Search:** Search for medicines by name.
- **Medicine Information:** View available medicine details, including strength and dosage form.
- **Location Detection:** Use the current location to find nearby pharmacies.
- **Nearby Pharmacy Search:** Discover pharmacies and view their addresses, phone numbers, and distances.
- **Interactive Map:** Explore pharmacy locations on an interactive map.
- **Pharmacy Selection:** Select a pharmacy from the results to locate it on the map.

### 💊 Pharmacist Features
- Dedicated pharmacist dashboard.
- Medicine management interface.
- Add medicine information.
- Set pharmacy location.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Frontend interactions |
| PHP | Backend development |
| MySQL | Database management |
| Leaflet.js | Interactive maps |
| OpenStreetMap | Map data and visualization |
| XAMPP | Local development environment |
| MySQL Workbench | Database administration |

---

## 🗂️ Project Structure

```text
Pharmora/
│
├── backend/
│   ├── login.php
│   ├── register.php
│   ├── get_pharmacies.php
│   └── import_pharmacies.php
│
├── frontend/
│   ├── index.html
│   │
│   ├── css/
│   │   └── style.css
│   │
│   ├── js/
│   │   ├── script.js
│   │   └── map.js
│   │
│   ├── pages/
│   │   ├── login.html
│   │   └── register.html
│   │
│   ├── dashboard/
│   │   └── customer.php
│   │
│   └── pharmacist/
│
└── README.md
```

---

## ⚙️ Installation & Setup

Follow these steps to run Pharmora locally.

### 1. Requirements
- XAMPP
- PHP
- MySQL Server
- MySQL Workbench
- Visual Studio Code
- A modern web browser

### 2. Clone the Repository

```bash
git clone https://github.com/hlaahmed2017-ai/Pharmora.git
```

### 3. Move the Project

Place the project folder inside:

```text
C:\xampp\htdocs\
```

### 4. Configure the Database

- Open MySQL Workbench.
- Create a database named `pharmora_db`.
- Create the required database tables.
- Configure your local database connection in `backend/db.php`.

**Note:** Database credentials and private configuration files are not included in the public repository. Configure them locally before running the application.

### 5. Run the Project

- Start Apache in XAMPP.
- Make sure your MySQL Server is running.
- Open your browser and visit:

```text
http://localhost/Pharmora/frontend/index.html
```

---

## 🗄️ Database

Pharmora uses MySQL to manage application data.

The main database entities include:

- **Users:** Stores customer, pharmacist, and administrator accounts.
- **Pharmacies:** Stores pharmacy names, addresses, contact information, and geographical coordinates.
- **Medicines:** Stores medicine names and descriptions.
- **Pharmacy Medicines:** Connects pharmacies with medicines and stores related price and quantity information.

---

## 🗺️ Mapping & Location Services

Pharmora uses Leaflet.js with OpenStreetMap to display pharmacy locations.

The map allows users to:
- View pharmacy markers.
- Explore pharmacy locations.
- Zoom in on a selected pharmacy.
- Use their current location to explore nearby pharmacies.

---

## 🎯 Project Goals

- Simplify the process of finding medicines.
- Help users discover nearby pharmacies.
- Reduce the time spent searching for pharmacy locations.
- Provide a user-friendly healthcare platform.
- Improve access to pharmacy-related information.

---

## 🚀 Future Improvements

- Real-time medicine availability updates.
- Medicine price comparison between pharmacies.
- Medication reminders and notifications.
- Improved pharmacist inventory management.
- Enhanced administrator dashboard.
- More advanced search and filtering options.

---

## 👩‍💻 Author

**Hla Ahmed**

Computer Science Student

GitHub: [@hlaahmed2017-ai](https://github.com/hlaahmed2017-ai)

---

## 📄 License

This project was developed for educational and academic purposes.
## 📸 Project Screenshots

### 🏠 Homepage
The Pharmora landing page introduces the platform and its main services.

![Pharmora Homepage](frontend/assets/screenshots/homepage.webp)

### 🔐 Login Page
A simple login interface for registered users.

![Pharmora Login](frontend/assets/screenshots/login.webp)

### 🗺️ Pharmacy Map
An interactive map displaying pharmacy locations around Cairo and Giza.

![Pharmora Pharmacy Map](frontend/assets/screenshots/pharmacy-map.webp)

