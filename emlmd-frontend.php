<?php

/**
 * Limmud-specific adjustments and custom coding
 */

class EM_Limmud_Frontend {
    public static function init() {
        add_action('em_booking_js', array(__CLASS__, 'em_booking_js'));
    }

	public static function em_booking_js() {
    ?>

        var FIRST_RUN = true;
        var ROOM_DOUBLE;
        var ROOM_TRIPLE;
        var ROOM_FAMILY_2_1;
        var ROOM_FAMILY_2_2;
        var ROOM_FAMILY_2_3;
        var ROOM_FAMILY_1_1;
        var ROOM_FAMILY_1_2;
        var ROOM_INVALID;
        var BUS_NO;
        var BUS_TEL_AVIV;
        var BUS_INVALID;
        var TICKET_3_DAYS;
        var TICKET_1_DAY;
        var TICKET_INVALID;
        var BED_TYPE_TWIN;
        var BED_TYPE_DOUBLE;
        var BED_TYPE_INVALID;

        function initGlobals() {
            if (!FIRST_RUN) {
                return;
            }
            FIRST_RUN = false;
            var roomType = document.getElementsByName("room_type");
            if (roomType.length > 0) {
                ROOM_DOUBLE = roomType[0].options[0].text;
                ROOM_TRIPLE = roomType[0].options[1].text;
                ROOM_FAMILY_2_1 = roomType[0].options[2].text;
                ROOM_FAMILY_2_2 = roomType[0].options[3].text;
                ROOM_FAMILY_2_3 = roomType[0].options[4].text;
                ROOM_FAMILY_1_1 = roomType[0].options[5].text;
                ROOM_FAMILY_1_2 = roomType[0].options[6].text;
                ROOM_INVALID = roomType[0].options[7].text;
            }

            var bedType = document.getElementsByName("bed_type");
            if (bedType.length > 0) {
                BED_TYPE_TWIN = bedType[0].options[0].text;
                BED_TYPE_DOUBLE = bedType[0].options[1].text;
                BED_TYPE_INVALID = bedType[0].options[2].text;
            }

            var busNeeded = document.getElementsByName("bus_needed");
            if (busNeeded.length > 0) {
                BUS_NO = busNeeded[0].options[0].text;
                BUS_TEL_AVIV = busNeeded[0].options[1].text;
                BUS_INVALID = busNeeded[0].options[2].text;
            }

            var ticketDays = document.getElementsByName("ticket_days");
            if (ticketDays.length > 0) {
                TICKET_3_DAYS = ticketDays[0].options[0].text;
                TICKET_1_DAY = ticketDays[0].options[1].text;
                TICKET_INVALID = ticketDays[0].options[2].text;
            }
        }

        function updateComboBox(name, types) {
            var els = document.getElementsByName(name);
            if (els.length > 0 ) {
                var curType = els[0];
                var i;

                if (types.length == curType.options.length) {
                    var updateNeeded = false;
                    for (i = curType.options.length - 1 ; i >= 0 ; i--) {
                        if (curType.options[i].text != types[i]) {
                            updateNeeded = true;
                        }
                    }
                    if (!updateNeeded)
                        return;
                }

                for (i = curType.options.length - 1 ; i >= 0 ; i--) {
                    curType.remove(i);
                }

                for (i = 0 ; i < types.length ; i++) {
                    curType.options[curType.options.length] = new Option(types[i]);
                }
                curType.value = types[0];
                curType.selectedIndex = 0;
            }
        }

        function displayElement(name, status) {
            var display = "none";
            if (status) {
                display = "block";
            }
            var els = document.getElementsByClassName(name);
            if (els.length > 0) {
                els[0].style.display = display;
            }
        }

        function displayField(name, status) {
            displayElement("input-field-" + name, status);
        }

        function displaySubmit(status) {
            els = document.getElementsByClassName("em-booking-submit");
            if (els.length > 0) {
                if (status) {
                    els[0].style.removeProperty("background-color");
                } else {
                    els[0].style.backgroundColor = "#bebebe";
                }
                els[0].disabled = !status;
            }
        }

        function displayElementByName(name, status) {
            var display = "none";
            if (status) {
                display = "block";
            }
            var els = document.getElementsByName(name);
            if (els.length > 0) {
                els[0].style.display = display;
            }
        }

        function updateForm() {
            var adults = 0;
            var kids = 0;
            var child_program = false;
            var toddlers = 0;
            var registration = "";
            var participation_type = "";
            var child_min_age = 2;
            var adult_min_age = 12;
            var real_adults = 0;

            var els = document.getElementsByName("em_tickets[377][spaces]");
            if (els.length > 0) {
                registration = "regular";
                participation_type = "hotel";
            } else {
                els = document.getElementsByName("em_tickets[385][spaces]");
                if (els.length > 0) {
                    registration = "no-accomodation";
                    participation_type = "no-accomodation";
                } else {
                    els = document.getElementsByName("em_tickets[391][spaces]");
                    if (els.length > 0) {
                        registration = "volunteers";
                        participation_type = "hotel";
                        els = document.getElementsByName("participation_type");
                        if ((els.length > 0) && (els[0].selectedIndex != 0)) {
                            participation_type = "no-accomodation";
                        }
                    } else {
                        els = document.getElementsByName("em_tickets[325][spaces]");
                        if (els.length > 0) {
                            registration = "one-day";
                        }
                    }
                }
            }

			if (!registration) {
                var personal_data = document.getElementsByName("personal_data");
                var photo_use = document.getElementsByName("photo_use");
                if ((personal_data.length > 0) && (photo_use.length > 0)) {
                    var display_submit = personal_data[0].checked && photo_use[0].checked;
                    displaySubmit(display_submit);
                }
				return;
			}

            if (participation_type == "no-accomodation") {
                child_min_age = 5;
                adult_min_age = 18;
            }

            var d1 = new Date("2026-12-17");
            var els = document.getElementsByClassName("em-attendee-fieldset");
            for (var i = 0; i < els.length; i++) {
                var inputs = els[i].querySelectorAll(".input-date-string");
                for (var j = 0; j < inputs.length; j++) {
                    var d2 = new Date(inputs[j].value);
                    var d3 = new Date(d1 - d2);
                    var age = Math.abs(d3.getUTCFullYear() - 1970);
                    if (age >= adult_min_age) {
                        adults++;
                    } else {
                        if (age >= child_min_age) {
                            kids++;
                        } else {
                            toddlers++;
                        }
                    }
                    if ((age >= 3) && (age <= 17)) {
                        child_program = true;
                    }
                    if (age >= 18) {
                        real_adults++;
                    }
                }

                /*
                var participation_types = els[i].querySelectorAll(".input-field-participation_type");
                for (var j = 0; j < participation_types.length; j++) {
                    if (participation_types[j].querySelector(".participation_type").selectedIndex == 0) {
                        participation_types[j].nextElementSibling.style.display = 'none';
                    } else {
                        participation_types[j].nextElementSibling.style.display = 'block';
                    }
                }
                */
            }

            var language = "ru";
            if (document.getElementsByTagName("html")[0].getAttribute("lang").includes("he")) {
                language = "he";
            }

            els = document.getElementsByName("summary_label");
            if (els.length > 0) {
                var summary_text = "";
                if ((adults == 0) && (kids == 0)) {
                    if (language == "ru") {
                        summary_text += "нет ни одного участника старше " + child_min_age + " лет";
                    } else {
                        summary_text += "אין אף משתתף/ת מעל גיל " + child_min_age;
                    }
                } else {
                    if (adults == 1) {
                        if (language == "ru") {
                            summary_text += "один взрослый участник (старше " + adult_min_age + " лет)";
                        } else {
                            summary_text += "משתתף/ת מבוגר/ת אחד/ת (מעל גיל " + adult_min_age + ")";
                        }
                    }
                    else if (adults > 1) {
                        if (language == "ru") {
                            summary_text += adults.toString() + " взрослых участника (старше " + adult_min_age + " лет)";
                        } else {
                            summary_text += adults.toString() + " משתתפים/ות מבוגרים/ות (מעל גיל " + adult_min_age + ")";
                        }
                    }
                    if ((kids > 0) && (summary_text != "")) {
                        if (toddlers > 0) {
                            summary_text += ", ";
                        } else {
                            if (language == "ru") {
                                summary_text += " и ";
                            } else {
                                summary_text += " ו";
                            }
                        }
                    }
                    if (kids == 1) {
                        if (language == "ru") {
                            summary_text += "один ребенок (от " + child_min_age + " до " + (adult_min_age - 1) + " лет)";
                        } else {
                            summary_text += "ילד/ה אחד/ת (מגיל " + child_min_age + " עד " + (adult_min_age - 1) + ")";
                        }
                    }
                    else if (kids > 1) {
                        if (language == "ru") {
                            summary_text += kids.toString() + " ребенка (от " + child_min_age + " до " + (adult_min_age - 1) + " лет)";
                        } else {
                            summary_text += kids.toString() + " ילדים/ות (מגיל " + child_min_age + " עד " + (adult_min_age - 1) + ")";
                        }
                    }
                    if (toddlers > 0) {
                        summary_text += " и ";
                        if (toddlers == 1) {
                            if (language == "ru") {
                                summary_text += "один малыш (младше " + child_min_age + " лет)";
                            } else {
                                summary_text += "תינוק אחד (עד גיל " + child_min_age + ")";
                            }
                        } else {
                            if (language == "ru") {
                                summary_text += toddlers.toString() + " малышей (младше " + child_min_age + " лет)";
                            } else {
                                summary_text += toddlers.toString() + " תינוקות (עד גיל " + child_min_age + ")";
                            }
                        }
                    }
                }
                if (language == "ru") {
                    els[0].innerText = "В вашей регистрации " + summary_text + ".";
                } else {
                    els[0].innerText = "ההזמנה כוללת " + summary_text + ".";
                }
                els[0].style.color = "dodgerblue";
            }

            initGlobals();

            var display_room_error = false;
            var room_error = "";
            if (participation_type == "hotel") {
                displayField("room_type", true);
                if (adults == 0) {
                    if (language == "ru") {
                        room_error = "В заказе должен присутствовать как минимум один взрослый участник (старше " + adult_min_age + " лет)";
                    } else {
                        room_error = "בהזמנה חייב/ת להיות לפחות מבוגר/ת אחד/ת (מעל גיל " + adult_min_age + ")";
                    }
                    updateComboBox("room_type", [ROOM_INVALID]);
                }
                else if (adults > 3) {
                    if (language == "ru") {
                        room_error = "В заказе не может быть больше трех взрослых участников (старше " + adult_min_age + " лет)";
                    } else {
                        room_error = "בהזמנה לא יכולים להיות יותר מ-3 משתתפים/ות מבוגרים/ות (מעל גיל " + adult_min_age + ")";
                    }
                    updateComboBox("room_type", [ROOM_INVALID]);
                }
                else if (kids == 0) {
                    if (adults == 3) {
                        updateComboBox("room_type", [ROOM_TRIPLE]);
                    } else if (adults == 2) {
                        updateComboBox("room_type", [ROOM_DOUBLE]);
                    } else {
                        if (language == "ru") {
                            room_error = "Количество участников не соответствует типу номера";
                        } else {
                            room_error = "מספר משתתפים/ות לא תואם את סוג החדר";
                        }
                        updateComboBox("room_type", [ROOM_DOUBLE]);
                    }
                } else {
                    if ((adults == 2) && (kids == 1)) {
                        updateComboBox("room_type", [ROOM_FAMILY_2_1]);
                    } else if ((adults == 2) && (kids == 2)) {
                        updateComboBox("room_type", [ROOM_FAMILY_2_2]);
                    } else if ((adults == 2) && (kids == 3)) {
                        updateComboBox("room_type", [ROOM_FAMILY_2_3]);
                    } else if ((adults == 1) && (kids == 1)) {
                        updateComboBox("room_type", [ROOM_FAMILY_1_1]);
                    } else if ((adults == 1) && (kids == 2)) {
                        updateComboBox("room_type", [ROOM_FAMILY_1_2]);
                    } else if ((adults == 1) && (kids > 2)) {
                        if (language == "ru") {
                            room_error = "У нас нет опции для размещения одного взрослого и более двух детей";
                        } else {
                            room_error = "אין לנו אפשרות לארח מבוגר אחד ויותר משני ילדים/ות";
                        }
                        updateComboBox("room_type", [ROOM_INVALID]);
                    } else {
                        if (language == "ru") {
                            room_error = "Вам необходимо заказать два отдельных номера";
                        } else {
                            room_error = "עליכם/ן להזמין שני חדרים נפרדים";
                        }
                        updateComboBox("room_type", [ROOM_INVALID]);
                    }
                }

                var els = document.getElementsByName("room_info_label");
                if (els.length > 0) {
                    els[0].innerText = "";
                    els[0].style.color = "darkorange";

                    if ((real_adults == 3) && (kids == 0)) {
                        if (language == "ru") {
                            els[0].innerText = "Напоминаем, что третья кровать меньше по размеру, чем две основные кровати, и может быть некомфортной для взрослых участников.";
                        } else {
                            els[0].innerText = "תזכורת: המיטה השלישית קטנה יותר משתי המיטות העיקריות, ולכן היא עשויה שלא להיות נוחה למשתתפים מבוגרים.";
                        }
                    }
                    /*
                    if (toddlers > 0) {
                        if (language == "ru") {
                            els[0].innerText = "Для младенцев младше 2 лет есть опция установить люльку в номер. Об этом необходимо будет сообщить работникам гостиницы при получении ключей и оплатить 100 ₪.";
                        } else {
                            els[0].innerText = "לתינוקות עד גיל 2 ישנה אפשרות להוסיף עריסה לחדר. יש להודיע על כך לעובדי המלון בעת קבלת המפתחות ולשלם 100 ₪.";
                        }
                    }
                    */
                    displayElementByName("room_info_label", els[0].innerText != "");
                }

                displayField("bed_type", true);
                updateComboBox("bed_type", [BED_TYPE_TWIN, BED_TYPE_DOUBLE]);
                /*
                displayField("bus_needed", true);
                updateComboBox("bus_needed", [BUS_NO, BUS_TEL_AVIV]);
                */
                displayField("ticket_days", false);
                updateComboBox("ticket_days", [TICKET_INVALID]);
            } else {
                displayField("room_type", false);
                updateComboBox("room_type", [ROOM_INVALID]);

                displayField("bed_type", false);
                updateComboBox("bed_type", [BED_TYPE_INVALID]);
                /*
                displayField("bus_needed", false);
                updateComboBox("bus_needed", [BUS_INVALID]);
                */
                displayField("ticket_days", true);
                updateComboBox("ticket_days", [TICKET_3_DAYS, TICKET_1_DAY]);
            }

            if (room_error != "") {
                var els = document.getElementsByName("room_error_label");
                if (els.length > 0) {
                    els[0].innerText = room_error;
                    els[0].style.color = "firebrick";
                }
                display_room_error = true;
            }
            displayElementByName("room_error_label", display_room_error);

            var child_program_label_div = document.getElementById("child_program_label_div");
            if (child_program_label_div) {
                if (child_program) {
                    child_program_label_div.style.display = "block";
                } else {
                    child_program_label_div.style.display = "none";
                }
            }

            var display_submit = !display_room_error;

            var personal_data = document.getElementsByName("personal_data");
            if ((personal_data.length > 0) && !personal_data[0].checked) {
                display_submit = false;
            }

            var photo_use = document.getElementsByName("photo_use");
            if ((photo_use.length > 0) && !photo_use[0].checked) {
                display_submit = false;
            }

            displaySubmit(display_submit);
        }

        $("select").change(updateForm);
        $(".em-tickets tbody").on("change", ".input-date-select", updateForm);
        $(".em-tickets tbody").on("change", ".input-field-participation_type", updateForm);
        $("#personal_data").change(updateForm);
        $("#photo_use").change(updateForm);
        updateForm();

    <?php
	}
}

EM_Limmud_Frontend::init();
