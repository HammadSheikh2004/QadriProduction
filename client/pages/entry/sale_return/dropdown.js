function myFunction() {
  document.getElementById("myDropdown").classList.toggle("show");
}
function toggleDropdown() {
  const dropdown = document.getElementById("myDropdown");
  dropdown.classList.toggle("show");
}

function filterDropdownOptions() {
  const input = document.getElementById("myInput");
  const filter = input.value.toUpperCase();
  const dropdown = document.getElementById("myDropdown");
  const links = dropdown.getElementsByTagName("a");

  for (let i = 0; i < links.length; i++) {
    const textValue = links[i].textContent || links[i].innerText;
    if (textValue.toUpperCase().includes(filter)) {
      links[i].style.display = "";
    } else {
      links[i].style.display = "none";
    }
  }
}
