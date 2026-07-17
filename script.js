document.addEventListener("DOMContentLoaded", () => {
    console.log("SCRIPT LOADED");

    initLogin();
    initAdmissionForm();
    initUI();
});

/* ===================== LOGIN FORM ===================== */

function initLogin() {
    const form = document.getElementById("loginform");
     const messageBox = document.getElementById("login-message");

    if (!form || !messageBox) return;

    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        const loginId = document.getElementById("login_id")?.value.trim();
        const password = document.getElementById("password")?.value;
        const role = document.getElementById("role")?.value;

        if (!loginId || !password || !role) {
            if (messageBox) {
                messageBox.textContent = "All fields are required";
                messageBox.style.color = "red";
            }
            return;
        }

        try {
            const response = await fetch("login.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    login_id: loginId,
                    password: password,
                    role: role
                })
            });

            const result = await response.json();

            if (result.status === "success") {
                if (messageBox) {
                    messageBox.style.color = "green";
                    messageBox.textContent = "Login successful. Redirecting...";
                }
                window.location.href = result.redirect;
            } else {
                if (messageBox) {
                    messageBox.style.color = "red";
                    messageBox.textContent = result.message;
                }
            }
        } catch (error) {
            if (messageBox) {
                messageBox.style.color = "red";
                messageBox.textContent = "Network error. Try again.";
            }
        }
    });
}

/* ===================== ADMISSION FORM ===================== */

function initAdmissionForm() {
    const form = document.getElementById("admission-form");
    if (!form) return;

    const fullname = document.getElementById("name");
    const dob = document.getElementById("DOB");
    const gender = document.getElementById("gender");
    const program = document.getElementById("program");
    const parent = document.getElementById("Guardian");
    const contact = document.getElementById("guardian-contact");
    const email = document.getElementById("email");
    const address = document.getElementById("address");
    const documents = document.getElementById("documents");

    const fullnameError = document.getElementById("name-error");
    const dobError = document.getElementById("DOB-error");
    const genderError = document.getElementById("gender-error");
    const programError = document.getElementById("program-error");
    const parentError = document.getElementById("Guardian-error");
    const contactError = document.getElementById("contact-error");
    const emailError = document.getElementById("email-error");
    const addressError = document.getElementById("address-error");
    const documentsError = document.getElementById("documents-error");

    form.addEventListener("submit", function (e) {
        e.preventDefault();

        document.querySelectorAll(".error-msg").forEach(err => err.textContent = "");

        const phonePattern = /^[0-9]+$/;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const maxSize = 3 * 1024 * 1024;
        let valid = true;

        if (!fullname?.value.trim()) {
            fullnameError.textContent = "Full name is required";
            valid = false;
        }

        if (!dob?.value) {
            dobError.textContent = "Date of Birth is required";
            valid = false;
        }

        if (!gender?.value) {
            genderError.textContent = "Please select your gender";
            valid = false;
        }

        if (!program?.value) {
            programError.textContent = "Please select a program";
            valid = false;
        }

        if (!parent?.value.trim()) {
            parentError.textContent = "Parent/Guardian name is required";
            valid = false;
        }

        if (!contact?.value.trim()) {
            contactError.textContent = "Phone number is required";
            valid = false;
        } else if (contact.value.length < 11) {
            contactError.textContent = "Phone number must be at least 11 digits";
            valid = false;
        } else if (!phonePattern.test(contact.value)) {
            contactError.textContent = "Only numbers are allowed";
            valid = false;
        }

        if (!email?.value.trim()) {
            emailError.textContent = "Email is required";
            valid = false;
        } else if (!emailPattern.test(email.value)) {
            emailError.textContent = "Please enter a valid email";
            valid = false;
        }

        if (!documents || documents.files.length === 0) {
            documentsError.textContent = "Please upload required documents";
            valid = false;
        } else if (documents.files[0].size > maxSize) {
            documentsError.textContent = "File must be less than 3MB";
            valid = false;
        }

        if (valid) {
            alert("Form submitted successfully");
            form.submit();
            form.reset();
        }
    });
}

/* ===================== UI / NAV / MODALS ===================== */

function initUI() {
    const enrollBtn = document.getElementById("enrollBtn");
    const menuToggle = document.getElementById("menuToggle");
    const menuClose = document.getElementById("menuClose");
    const navLinks = document.getElementById("navLinks");
    const nav = document.querySelectorAll(".nav-link");
    const faders = document.querySelectorAll(".fade-in");

    const openFormBtn = document.querySelectorAll(".open-form-btn");
    const modall = document.getElementById("admission-modal");
    const closeBtnn = document.querySelector(".close-btn");

    if (enrollBtn) {
        enrollBtn.addEventListener("click", () => {
            alert("Admissions Portal coming soon!");
        });
    }

    if (faders.length) {
        window.addEventListener("scroll", () => {
            faders.forEach(section => {
                const sectionTop = section.getBoundingClientRect().top;
                if (sectionTop < window.innerHeight - 100) {
                    section.classList.add("show");
                }
            });
        });
    }

    if (menuToggle && menuClose && navLinks) {
        menuToggle.addEventListener("click", () => navLinks.classList.add("active"));
        menuClose.addEventListener("click", () => navLinks.classList.remove("active"));

        nav.forEach(link => {
            link.addEventListener("click", () => navLinks.classList.remove("active"));
        });

        document.addEventListener("click", (e) => {
            if (
                navLinks.classList.contains("active") &&
                !navLinks.contains(e.target) &&
                !menuToggle.contains(e.target)
            ) {
                navLinks.classList.remove("active");
            }
        });
    }

    if (openFormBtn.length && modall && closeBtnn) {
        openFormBtn.forEach(btn => {
            btn.addEventListener("click", e => {
                e.preventDefault();
                modall.style.display = "flex";
                modall.style.zIndex = "9999";
            });
        });

        closeBtnn.addEventListener("click", () => {
            modall.style.display = "none";
        });

        window.addEventListener("click", e => {
            if (e.target === modall) {
                modall.style.display = "none";
            }
        });
    }
}
