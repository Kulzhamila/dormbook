// DormBook — клиенттік JavaScript
document.addEventListener("DOMContentLoaded", function () {

    // 1. Мобильді мәзір (кішкене экранда ☰ батырмасы)
    const burger = document.getElementById("burger");
    const nav = document.getElementById("nav");

    if (burger && nav) {
        burger.addEventListener("click", function () {
            nav.classList.toggle("open");
        });
    }

    // Форма астындағы қате мәтінін көрсету
    function showError(form, text, isSuccess) {
        const box = form.querySelector(".form-error");
        if (box) {
            box.textContent = text;
            box.style.color = isSuccess ? "#1d8a45" : "";
            box.hidden = false;
        } else {
            alert(text);
        }
    }

    // 2. Брондау формасы: шығу күні кіру күнінен кейін болуы керек
    document.querySelectorAll(".booking-form").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            const start = form.querySelector("[name=start_date]").value;
            const end = form.querySelector("[name=end_date]").value;

            if (start && end && end <= start) {
                e.preventDefault();
                showError(form, "Шығу күні кіру күнінен кейін болуы керек.");
            }
        });
    });

    // 3. Тіркелу формасы: құпиясөздер сәйкес пе?
    const registerForm = document.getElementById("registerForm");

    if (registerForm) {
        registerForm.addEventListener("submit", function (e) {
            const pass = document.getElementById("password").value;
            const confirm = document.getElementById("confirm_password").value;

            if (pass !== confirm) {
                e.preventDefault();
                showError(registerForm, "Құпиясөздер сәйкес келмейді.");
            }
        });
    }

    // 4. Пікір формасы (14-апта): жұлдызша таңдалды ма?
    const reviewForm = document.getElementById("reviewForm");

    if (reviewForm) {
        reviewForm.addEventListener("submit", function (e) {
            const rated = reviewForm.querySelector("[name=rating]:checked");
            const comment = reviewForm.querySelector("[name=comment]").value.trim();

            if (!rated) {
                e.preventDefault();
                showError(reviewForm, "Жұлдызша арқылы баға қойыңыз.");
            } else if (comment.length < 10) {
                e.preventDefault();
                showError(reviewForm, "Пікір кемінде 10 таңбадан тұруы керек.");
            }
        });
    }

    // 5. Құжат жүктеу (14-апта): түрі мен көлемін жібермей тұрып тексеру
    const docInput = document.getElementById("document");

    if (docInput) {
        docInput.addEventListener("change", function () {
            const file = docInput.files[0];
            if (!file) return;

            const okType = /\.(pdf|jpe?g|png)$/i.test(file.name);
            if (!okType || file.size > 2 * 1024 * 1024) {
                alert("Тек PDF, JPG немесе PNG файл, көлемі 2 МБ-қа дейін.");
                docInput.value = "";
            }
        });
    }

    // 6. Әкімші: жоюдан бұрын растау сұрау
    document.querySelectorAll(".delete-form").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!confirm(form.dataset.confirm || "Өшіруді растайсыз ба?")) {
                e.preventDefault();
            }
        });
    });
});
