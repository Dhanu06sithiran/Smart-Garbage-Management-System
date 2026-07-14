/**
 * Custom Select Class
 */
class CustomSelectImg {
    constructor() {
 
    }
    init() {
        const $self = this;
        document.querySelectorAll(".custom-select-field").forEach(function (el, idx) {
            var _createdTemplate = $self.createTemplate(el, idx);
            el.append(_createdTemplate);
 
 
            $self.clickEvent(el);
            $self.SelectOption(el);
 
 
            document.addEventListener("click", e => {
                if (el.classList.contains('menu-shown')) {
                    if (el.querySelectorAll(".custom-select-container").length > 0) {
                        if (!el.querySelector(".custom-select-container").contains(e.target)) {
                            $self.ShowHideMenu(el)
                        }
                    }
                }
            })
 
            document.addEventListener("keypress", e => {
                if (el.classList.contains('menu-shown')) {
                    if (el.querySelectorAll(".custom-select-container").length > 0) {
                        if (!el.querySelector(".custom-select-container").contains(e.target)) {
                            $self.ShowHideMenu(el)
                        }
                    }
                }
            })
 
            el.querySelector("select").addEventListener("change", function (e) {
                e.preventDefault()
                var selected = this.value
                if (selected == "") {
                    el.querySelector(".custom-select-selected").innerHTML = (`
                        <div class="custom-select-option-text custom-select-none-selected">Select Here...</div>
                    `)
                } else {
                    el.querySelector(`.custom-select-options .custom-select-option[data-value="${selected}"]`).click()
                }
            })
        })
 
 
    }
 
    /**
     * Create Dropdown template
     */
    createTemplate(el, idx) {
        var select = el.querySelector("select")
        var id = "CustomSelectDD" + (select.getAttribute("id") || select.getAttribute("name") || ("CustomSelect" + idx))
        var options = select.querySelectorAll("option")
        var customSelect = document.createElement('div')
        customSelect.setAttribute("id", id);
        customSelect.setAttribute("class", "custom-select-container");
 
        customSelect.innerHTML = (`
        <div class="custom-select-selected"></div>
        <div class="custom-select-options"></div>
        `);
 
        if (options.length > 0) {
            for (var i = 0; i < options.length; i++) {
                var optionItem = document.createElement("div")
                optionItem.setAttribute("class", "custom-select-option")
                var optEl = options[i]
                var imgSrc = optEl.dataset.img || "";
 
                optionItem.dataset.value = optEl.getAttribute("value") || optEl.innerText;
                optionItem.dataset.imgSrc = imgSrc
                optionItem.innerHTML = (`
                <div class="custom-select-option-img"><img src="${imgSrc}" alt="Custom Select Option (${optEl.innerText})"></div>
                <div class="custom-select-option-text">${optEl.innerText}</div>
                `)
                if (select.value == (optEl.getAttribute("value") || optEl.innerText)) {
                    optionItem.classList.add("selected");
                }
                customSelect.querySelector(".custom-select-options").append(optionItem)
            }
        }
 
        if (select.querySelectorAll("option[selected]").length > 0) {
            var SelOptEl = select.querySelector("option[selected]")
            var SelImgSrc = SelOptEl.dataset.img || "";
 
            customSelect.querySelector(".custom-select-selected").innerHTML = (`
                <div class="custom-select-option-img"><img src="${SelImgSrc}" alt="Custom Select Option (${SelOptEl.innerText})"></div>
                <div class="custom-select-option-text">${SelOptEl.innerText}</div>
            `)
        } else {
            customSelect.querySelector(".custom-select-selected").innerHTML = (`
                <div class="custom-select-option-text custom-select-none-selected">Select Here...</div>
            `)
        }
 
        return customSelect;
    }
 
    /**
     * Select Field Click Event
     */
    clickEvent(el) {
        const $self = this;
        if (!!el.querySelector("label.custom-select-label")) {
            el.querySelector("label.custom-select-label").addEventListener("click", function () {
                $self.ShowHideMenu(el)
            })
        }
        if (!!el.querySelector(".custom-select-selected")) {
            el.querySelector(".custom-select-selected").addEventListener("click", function () {
                $self.ShowHideMenu(el)
            })
        }
    }
 
    /**
     * Show/Hide Menu (options)
     */
    ShowHideMenu(el) {
        const $self = this;
        var shownClass = el.classList.contains('menu-shown')
 
        if (shownClass) {
            el.classList.remove('menu-shown')
        } else {
            el.classList.add('menu-shown')
        }
    }
 
    /**
     * Option Selected Event
     */
    SelectOption(el) {
        const $self = this;
        el.querySelectorAll(".custom-select-option").forEach(function (optionEL) {
            optionEL.addEventListener("click", function (e) {
                e.preventDefault();
                var data = optionEL.dataset
                if (el.querySelectorAll('.custom-select-option.selected').length > 0) {
                    el.querySelector('.custom-select-option.selected').classList.remove("selected");
                }
                optionEL.classList.add('selected');
                el.querySelector(`select`).value = data.value || optionEL.querySelector(".custom-select-option-text") || "";
 
                el.querySelector(".custom-select-selected").innerHTML = (`
                    <div class="custom-select-option-img"><img src="${data.imgSrc}" alt="Custom Select Option (${optionEL.querySelector(".custom-select-option-text").innerText})"></div>
                    <div class="custom-select-option-text">${optionEL.querySelector(".custom-select-option-text").innerText}</div>
                `)
                $self.ShowHideMenu(el)
            })
        })
    }
 
}
 
const __CustomSelect = new CustomSelectImg();
 
window.onload = function () {
    __CustomSelect.init();
}
let kgRef = document.getElementById("kg");
let lbRef = document.getElementById("lb");

let convertFromKg = () => {
  let kg = kgRef.value;
  //toFixed(2) limits the decimals to 2 digits.
  lbRef.value = (kg * 10).toFixed(2);
  ozRef.value = (kg * 35.274).toFixed(2);
};

let convertFromLb = () => {
  let lb = lbRef.value;
  kgRef.value = (lb / 3.3205).toFixed(2);
  ozRef.value = (lb * 16).toFixed(2);
};


kgRef.addEventListener("input", convertFromKg);
lbRef.addEventListener("input", convertFromLb);
window.addEventListener("load", convertFromKg);

document.getElementById('popupButton').addEventListener('click', function() {
    document.getElementById('popupMessage').style.display = 'block';
});

document.getElementById('closeButton').addEventListener('click', function() {
    document.getElementById('popupMessage').style.display = 'none';
});
