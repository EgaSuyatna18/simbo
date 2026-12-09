// All the comments/documentations were done using GTP
// Honestly, so much easier to document stuff

// Select all elements with the attribute "data-tab"
const tabs = document.querySelectorAll("[data-tab]");

// Add a click event listener to each tab
tabs.forEach(function (tab) {
  tab.addEventListener("click", function () {
    // Get the value of the clicked tab's "data-tab" attribute
    const currentTab = this.getAttribute("data-tab");

    // Loop through all tabs
    tabs.forEach(function (tab) {
      // Get the value of each tab's "data-tab" attribute
      const tabData = tab.getAttribute("data-tab");

      // Add or remove the "selected" class based on the current tab
      if (tabData === currentTab) {
        tab.classList.add("selected");
      } else {
        tab.classList.remove("selected");
      }
    });
  });
});

// Select the filter button and menu list elements
const filterButton = document.querySelector("[data-menu] .filter");
const menuList = document.querySelector("[data-menu] .list");

// Select the data-menu element itself
const menu = document.querySelector("[data-menu]");

// Toggle the menu visibility
const toggleMenu = function () {
  menuList.classList.toggle("show"); // Toggle the "show" class on the menu list
  menu.classList.toggle("selected"); // Toggle the "selected" class on the data-menu element
};

// Add event listener to the filter button
filterButton.addEventListener("click", toggleMenu);

// Close the menu when clicking outside of it
document.addEventListener("click", function (event) {
  const target = event.target;

  // Check if the target is outside the menu list and filter button
  if (!menuList.contains(target) && !filterButton.contains(target)) {
    menuList.classList.remove("show"); // Remove the "show" class from the menu list
    menu.classList.remove("selected"); // Remove the "selected" class from the data-menu element
  }
});

// Get the container element with the class "items"
const container = document.querySelector(".items");

// Get all the items within the container, which are div elements nested inside section elements
const items = container.querySelectorAll("section > div > div");

// Add drag and drop functionality to each item
items.forEach(function (item) {
  item.draggable = true; // Set item as draggable
  item.addEventListener("dragstart", dragStart); // Event listener for drag start
  item.addEventListener("dragenter", dragEnter); // Event listener for drag enter
  item.addEventListener("dragover", dragOver); // Event listener for drag over
  item.addEventListener("dragleave", dragLeave); // Event listener for drag leave
  item.addEventListener("drop", drop); // Event listener for drop
  item.classList.add("draggable"); // Add "draggable" class to the item
});

// Drag and Drop API event handlers
// Reference: https://developer.mozilla.org/en-US/docs/Web/API/HTML_Drag_and_Drop_API

function dragStart(event) {
  console.log("dragStart");
  draggedElement = event.target; // Store the dragged element
  event.dataTransfer.setData("text/plain", event.target.id); // Set data for the dragged element
}

function dragEnter(event) {
  console.log("dragEnter");
  const target = event.target.closest(".draggable"); // Find the closest draggable ancestor
  if (target && target !== draggedElement) {
    target.classList.add("drag-over"); // Add "drag-over" class to the target
  }
}

function dragOver(event) {
  console.log("dragOver");
  event.preventDefault(); // Prevent the default behavior
}

function dragLeave(event) {
  console.log("dragLeave");
  const target = event.target.closest(".draggable"); // Find the closest draggable ancestor
  if (target && target !== draggedElement) {
    target.classList.remove("drag-over"); // Remove "drag-over" class from the target
  }
}

function drop(event) {
  console.log("drop");
  event.preventDefault(); // Prevent the default behavior
  const target = event.target.closest(".draggable"); // Find the closest draggable ancestor
  if (target && target !== draggedElement) {
    target.classList.remove("drag-over"); // Remove "drag-over" class from the target

    const targetParent = target.parentNode; // Get the parent of the target element
    const draggedParent = draggedElement.parentNode; // Get the parent of the dragged element

    if (targetParent === draggedParent) {
      // Same parent
      const targetIndex = Array.from(targetParent.children).indexOf(target); // Get the index of the target element
      const draggedIndex = Array.from(targetParent.children).indexOf(
        draggedElement
      ); // Get the index of the dragged element

      if (draggedIndex < targetIndex) {
        // Move the dragged element after the target element
        targetParent.insertBefore(draggedElement, target.nextSibling);
      } else {
        // Move the dragged element before the target element
        targetParent.insertBefore(draggedElement, target);
      }
    } else {
      // Different parents
      const placeholder = document.createElement("div"); // Create a placeholder element
      draggedParent.insertBefore(placeholder, draggedElement.nextSibling); // Insert placeholder after the dragged element
      targetParent.insertBefore(draggedElement, target); // Move the dragged element to the target's parent
      draggedParent.insertBefore(target, placeholder); // Move the target element to the dragged element's parent
      draggedParent.removeChild(placeholder); // Remove the placeholder element
    }
  }
  draggedElement = null; // Reset the dragged element variable
}

// Array of SVG samples
const svgSamples = [
  {
    svg:
      '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"><path fill="currentColor" d="M18 2H6v2H4v2H2v12h2v2h2v2h12v-2h2v-2h2V6h-2V4h-2V2zm0 2v2h2v12h-2v2H6v-2H4V6h2V4h12zm-8 6h4v4h-4v-4zM8 6h8v2H8V6zm0 10H6V8h2v8zm8 0v2H8v-2h8zm0 0h2V8h-2v8z"/></svg>',
    value: "regular"
  },
  {
    svg:
      '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"><path fill="currentColor" d="M19 3H3v4h2v2h2v2h2v2h2v6H7v2h10v-2h-4v-6h2v-2h2V9h2V7h2V3h-2zm0 4H5V5h14v2z"/></svg>',
    value: "heroic"
  },
  {
    svg:
      '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"><path fill="currentColor" d="M14 3h-4v2H8v4h2v2h1v8H6v-4h2v-2H4v6h2v2h12v-2h2v-6h-4v2h2v4h-5v-8h1V9h2V5h-2V3zm0 2v4h-4V5h4z"/></svg>',
    value: "legendary"
  },
  {
    svg:
      '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"><path fill="currentColor" d="M8 6h8v2H8V6zm-4 4V8h4v2H4zm-2 2v-2h2v2H2zm0 2v-2H0v2h2zm2 2H2v-2h2v2zm4 2H4v-2h4v2zm8 0v2H8v-2h8zm4-2v2h-4v-2h4zm2-2v2h-2v-2h2zm0-2h2v2h-2v-2zm-2-2h2v2h-2v-2zm0 0V8h-4v2h4zm-10 1h4v4h-4v-4z"/></svg>',
    value: "heroic"
  },
  {
    svg:
      '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"><path fill="currentColor" d="M18 2h-2v2h-2v2h-2v2h-2v2H8v2H6v2H4v2H2v6h6v-2h2v-2h2v-2h2v-2h2v-2h2v-2h2V8h2V6h-2V4h-2V2zm0 8h-2v2h-2v2h-2v2h-2v2H8v-2H6v-2h2v-2h2v-2h2V8h2V6h2v2h2v2zM6 16H4v4h4v-2H6v-2z"/></svg>',
    value: "legendary"
  }
];

// Function to handle adding an item
function addItem() {
  // Get all the SVG elements within the "items" container
  const svgElements = document.querySelectorAll(".items svg");

  // Check if all SVG elements have a path
  const allSvgWithPath = Array.from(svgElements).every((svg) =>
    svg.querySelector("path")
  );

  // Check if there is an SVG element without a path
  if (!allSvgWithPath) {
    // Find the first SVG element without a path
    const svgToReplace = Array.from(svgElements).find(
      (svg) => !svg.querySelector("path")
    );

    // Check if there is an SVG element to replace
    if (svgToReplace) {
      // Generate a random index to select a sample SVG
      const randomIndex = Math.floor(Math.random() * svgSamples.length);

      // Get the sample SVG and its associated value
      const { svg, value } = svgSamples[randomIndex];

      // Replace the SVG element with the sample SVG
      svgToReplace.innerHTML = svg;

      // Add the CSS class based on the value
      svgToReplace.setAttribute("class", value);

      // Update the inventory count and weight
      updateInventory();
    }
  }
}

// Add event listener to the "Add Item" button
const addItemButton = document.getElementById("add-item");
addItemButton.addEventListener("click", addItem);
