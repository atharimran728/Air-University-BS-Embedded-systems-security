function checkPasswordStrength() {
  const studentName = document.getElementById("studentName").value.trim();
  const password = document.getElementById("passwordInput").value;
  const result = document.getElementById("resultMessage");

  if (studentName === "" || password.trim() === "") {
    result.textContent = "Please enter both your name and a password.";
    result.style.color = "red";
  } else if (password.length < 8) {
    result.textContent = "Weak Password: Use at least 8 characters.";
    result.style.color = "#b45309";
  } else {
    result.textContent = `Strong Password! Good job, ${studentName}.`;
    result.style.color = "green";
  }
}

document.getElementById("checkBtn").addEventListener("click", checkPasswordStrength);
