document.addEventListener("DOMContentLoaded", () => {
    const html = document.documentElement;
    const themeToggle = document.getElementById("themeToggle");
    const themeIcon = document.getElementById("themeIcon");
    const analyzeForm = document.getElementById("analyzeForm");
    const clientRequest = document.getElementById("clientRequest");
    const analyzeButton = document.getElementById("analyzeButton");
    const statusMessage = document.getElementById("statusMessage");
    const resultsContainer = document.getElementById("resultsContainer");
    const characterCount = document.getElementById("characterCount");
    const clearButton = document.getElementById("clearButton");
    const exampleButton = document.getElementById("exampleButton");

    // 1. THEME
    function applyTheme(theme) {
        html.setAttribute("data-theme", theme);

        if (themeIcon) {
            themeIcon.textContent = theme === "dark" ? "☀" : "☾";
        }

        if (themeToggle) {
            themeToggle.title = theme === "dark"
                ? "Switch to light mode"
                : "Switch to dark mode";
        }
        localStorage.setItem("briefready-theme", theme);
    }

    const savedTheme = localStorage.getItem("briefready-theme") || "dark";
    applyTheme(savedTheme);
    themeToggle?.addEventListener("click", () => {
        const currentTheme = html.getAttribute("data-theme");
        applyTheme(currentTheme === "dark" ? "light" : "dark");
    });

    
    // 2. CHARACTER COUNTER
    function updateCharacterCount() {
        if (!clientRequest || !characterCount) return;
        const length = clientRequest.value.length;
        characterCount.textContent = length.toLocaleString() + " / 12,000";
        characterCount.style.color = length > 11000 ? "#f59e0b" : "";
    }
    clientRequest?.addEventListener("input", updateCharacterCount);
    updateCharacterCount();
    
    // 3. EXAMPLE REQUEST
    exampleButton?.addEventListener("click", () => {
        clientRequest.value =
            "I want to develop a vehicle service management system for my automobile workshop. " +
            "Customers should be able to book service appointments and track their vehicle repair status. " +
            "Mechanics should be able to update repair progress and add service details. " +
            "I also need monthly revenue reports, but I haven't decided whether customers should receive SMS or email notifications.";

        updateCharacterCount();
        clientRequest.focus();
        statusMessage.textContent = "Example request loaded. You can edit it before analysis.";
    });

    
    // 4. CLEAR REQUEST AND RESULTS
    clearButton?.addEventListener("click", () => {
        clientRequest.value = "";
        updateCharacterCount();
        resultsContainer.replaceChildren();
        resultsContainer.hidden = true;
        statusMessage.textContent = "";
        clientRequest.focus();
    });

    
    // 5. SAFE ELEMENT CREATION
    function createElement(tag, className = "", text = "") {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== null && text !== undefined) {
            element.textContent = String(text);
        }
        return element;
    }

    function createLabelValue(label, value, className = "") {
        const wrapper = createElement("div", "result-detail");
        wrapper.appendChild(createElement("strong", "detail-label", label));
        wrapper.appendChild(createElement("p", className || "detail-value", value || "Not provided."));
        return wrapper;
    }

    function createEvidence(text) {
        if (!text) return null;
        const evidence = createElement("div", "evidence-box");
        const icon = createElement("span", "evidence-icon", "❝");
        const content = createElement("div", "evidence-content");
        content.appendChild(createElement("strong", "", "Original client evidence"));
        content.appendChild(createElement("p", "", text));
        evidence.append(icon, content);
        return evidence;
    }

    // 6. RESULTS HEADER
    function renderResultsHeader(data) {
        const header = createElement("div", "results-header");
        const headingContent = createElement("div", "results-heading-content");
        headingContent.appendChild(createElement("span", "results-eyebrow", "✦ AI ANALYSIS COMPLETE"));
        headingContent.appendChild(createElement("h2", "results-main-title", data.project_title || "Your Project Analysis"));
        headingContent.appendChild(createElement("p", "results-overview", data.project_overview || "Your client request has been analyzed."));
        header.appendChild(headingContent);
        header.appendChild(createElement("span", "analysis-status-badge", "✓ Analysis Ready"));
        resultsContainer.appendChild(header);
    }
    
    // 7. SUMMARY STATISTIC
    function renderSummary(data) {
        const sections = [
            {
                icon: "✓",
                label: "Confirmed",
                count: data.confirmed_requirements.length,
                type: "confirmed"
            },
            {
                icon: "⚠",
                label: "Unclear",
                count: data.unclear_requirements.length,
                type: "unclear"
            },
            {
                icon: "ⓘ",
                label: "Missing",
                count: data.missing_information.length,
                type: "missing"
            },
            {
                icon: "❓",
                label: "Questions",
                count: data.clarification_questions.length,
                type: "questions"
            }
        ];

        const summary = createElement("div", "results-summary");

        sections.forEach(stat => {
            const card = createElement("div", `summary-card summary-${stat.type}`);
            card.appendChild(createElement("span", "summary-icon", stat.icon));
            const content = createElement("div", "summary-content");
            content.appendChild(createElement("strong", "summary-count", stat.count));
            content.appendChild(createElement("span", "summary-label", stat.label));
            card.appendChild(content);
            summary.appendChild(card);
        });
        resultsContainer.appendChild(summary);
    }

    // 8. SECTION HEADER
    function createSectionHeader(icon, title, description, count) {
        const header = createElement("div", "result-section-header");
        const left = createElement("div", "result-section-heading");
        left.appendChild(createElement("span", "section-icon", icon));
        const textContent = createElement("div", "section-heading-text");
        textContent.appendChild(createElement("h3", "", title));
        textContent.appendChild(createElement("p", "", description));
        left.appendChild(textContent);
        header.appendChild(left);
        header.appendChild(createElement("span", "section-count", count));
        return header;
    }

    // 9. GENERIC SECTION
    function createResultSection(type, icon, title, description, items) {
        const section = createElement("section", `result-section result-${type}`);
        section.appendChild(createSectionHeader(icon, title, description, items.length));
        const content = createElement("div", "result-section-content");
        if (items.length === 0) {
            content.appendChild(createElement("p", "empty-state", "No items identified in this section."));
        }
        section.appendChild(content);
        resultsContainer.appendChild(section);
        return content;
    }
    
    // 10. CONFIRMED REQUIREMENTS
    function renderConfirmedRequirements(items) {
        const content = createResultSection("confirmed", "✓", "Confirmed Requirements", "Details explicitly mentioned by your client.", items);

        items.forEach((item, index) => {
            const card = createElement("article", "requirement-card");
            const top = createElement("div", "requirement-card-top");
            top.appendChild(createElement("span", "item-number", String(index + 1).padStart(2, "0")));
            top.appendChild(createElement("span", "item-status confirmed-status", "✓ Confirmed"));
            card.appendChild(top);
            card.appendChild(createLabelValue("Requirement",item.requirement));
            const evidence = createEvidence(item.evidence);
            if (evidence) card.appendChild(evidence);
            content.appendChild(card);
        });
    }
    
    // 11. UNCLEAR REQUIREMENTS
    function renderUnclearRequirements(items) {
        const content = createResultSection("unclear","⚠", "Unclear Requirements","Details that need more explanation from the client.",items);
        items.forEach((item, index) => {
            const card = createElement("article","requirement-card");        
            const top = createElement("div", "requirement-card-top");
            top.appendChild(createElement("span","item-number", String(index + 1).padStart(2, "0")));
            top.appendChild(createElement("span", "item-status unclear-status", "⚠ Needs clarification"));
            card.appendChild(top);
            card.appendChild(createLabelValue("Unclear item", item.requirement));
            const evidence = createEvidence(item.evidence);
            if (evidence) card.appendChild(evidence);
            content.appendChild(card);
        });
    }
    
    // 12. MISSING INFORMATION
    function renderMissingInformation(items) {
        const content = createResultSection("missing", "ⓘ", "Missing Information", "Important project details not mentioned in the request.", items);
        items.forEach((item, index) => {
            const card = createElement("article", "requirement-card");
            card.appendChild(createElement("span", "item-number", "MISSING DETAIL " + String(index + 1).padStart(2, "0")));
            card.appendChild(createLabelValue("Information needed", item.information));
            card.appendChild(createLabelValue("Why is it important?", item.reason));
            content.appendChild(card);
        });
    }
    
    // 13. CLARIFICATION QUESTIONS
    function renderClarificationQuestions(items) {
        const content = createResultSection("questions", "❓", "Clarification Questions", "Ask these questions before starting development.", items);
        items.forEach((item, index) => {
            const priority = String(item.priority || "Medium").toLowerCase();
            const safePriority = ["high", "medium", "low"].includes(priority) ? priority : "medium";
            const card = createElement("article", "question-card");
            const top = createElement("div", "question-card-top");
            top.appendChild(createElement("span","item-number","QUESTION " + String(index + 1).padStart(2, "0")));
            top.appendChild(createElement("span", `priority-badge priority-${safePriority}`, safePriority.toUpperCase() + " PRIORITY"));
            card.appendChild(top);
            card.appendChild(createElement("h4", "question-text", item.question || "Question not provided."));
            card.appendChild(createLabelValue("Why ask this?", item.reason));
            content.appendChild(card);
        });
    }
    
    // 14. DELIVERABLES CHECKLIST
    function renderDeliverables(items) {
        const content = createResultSection("deliverables","☑", "Deliverables Checklist", "Track the project deliverables as they are completed.", items);

        if (items.length === 0) return;

        const checklist = createElement("div", "deliverables-list");
        const progressWrapper = createElement("div", "checklist-progress");
        const progressText = createElement("span", "progress-text", `0 of ${items.length} completed`);
        const progressTrack = createElement("div", "progress-track");
        const progressBar = createElement("div", "progress-bar");
        progressTrack.appendChild(progressBar);
        progressWrapper.append(progressText, progressTrack);
        checklist.appendChild(progressWrapper);

        items.forEach((item, index) => {
            const row = createElement("label", "deliverable-item");
            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.className = "deliverable-checkbox";
            checkbox.id = "deliverable-" + index;
            const checkmark = createElement("span", "custom-checkbox");
            const task = createElement("span", "deliverable-task", item.task || "Untitled deliverable");
            const status = createElement("span", "deliverable-status", item.status || "To Be Confirmed");
            const textWrapper = createElement("span", "deliverable-text-wrapper");
            textWrapper.append(task, status);
            row.append(checkbox, checkmark, textWrapper);

            checkbox.addEventListener("change", () => {
                row.classList.toggle("deliverable-completed", checkbox.checked);
                const completed = checklist.querySelectorAll(".deliverable-checkbox:checked").length;
                const percentage = (completed / items.length) * 100;
                progressText.textContent = `${completed} of ${items.length} completed`;
                progressBar.style.width = percentage + "%";
            });
            checklist.appendChild(row);
        });
        content.appendChild(checklist);
    }

    // 15. EDITABLE PROJECT BRIEF
    function renderDraftBrief(brief) {
        const section = createElement("section", "result-section result-brief");
        section.appendChild(
            createSectionHeader(
                "✎",
                "Draft Project Brief",
                "Review and edit the generated brief before sharing it.",
                "EDITABLE"
            )
        );
        const content = createElement("div", "result-section-content");
        const editor = createElement("textarea", "brief-editor");
        editor.id = "draftBriefText";
        editor.value = brief || "No draft brief generated.";
        editor.setAttribute("aria-label", "Editable project brief");
        editor.rows = 18;
        content.appendChild(editor);
        const footer = createElement("div", "brief-editor-footer");
        footer.appendChild(createElement("span", "brief-helper", "You can edit this brief before copying."));
        const copyButton = createElement("button", "copy-brief-btn", "▣  Copy Edited Brief");
        copyButton.type = "button";
        copyButton.addEventListener("click", async () => {
            try {
                await navigator.clipboard.writeText(editor.value);
                copyButton.textContent = "✓ Copied Successfully!";
                copyButton.classList.add("copy-success");
                setTimeout(() => {
                    copyButton.textContent = "▣  Copy Edited Brief";
                    copyButton.classList.remove("copy-success");
                }, 2000);

            } catch (error) {
                editor.focus();
                editor.select();
                const copied = document.execCommand("copy");
                copyButton.textContent = copied
                    ? "✓ Copied Successfully!"
                    : "Copy failed. Please use Ctrl + C.";
                console.error("Clipboard error:", error);
            }
        });
        footer.appendChild(copyButton);
        content.appendChild(footer);
        section.appendChild(content);
        resultsContainer.appendChild(section);
    }

    
    // 16. VALIDATE AND DISPLAY RESULTS
    function displayResults(data) {
        if (!data || typeof data !== "object") {
            throw new Error("Invalid analysis response received.");
        }

        const requiredArrays = ["confirmed_requirements", "unclear_requirements", "missing_information", "clarification_questions", "deliverables"];

        requiredArrays.forEach(key => {
            if (!Array.isArray(data[key])) {
                throw new Error( `Invalid response: ${key} is missing or is not an array.` );
            }
        });

        resultsContainer.replaceChildren();
        renderResultsHeader(data);
        renderSummary(data);
        renderConfirmedRequirements(data.confirmed_requirements);
        renderUnclearRequirements(data.unclear_requirements);
        renderMissingInformation(data.missing_information);
        renderClarificationQuestions(data.clarification_questions);
        renderDeliverables(data.deliverables);
        renderDraftBrief(data.project_brief);
        resultsContainer.hidden = false;
    }
    
    // 17. SUBMIT REQUEST TO PHP
    analyzeForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const requestText = clientRequest.value.trim();
        if (!requestText) {
            statusMessage.textContent = "Please enter a client project request.";
            clientRequest.focus();
            return;
        }

        if (requestText.length < 20) {
            statusMessage.textContent = "Please provide a more detailed project request.";
            clientRequest.focus();
            return;
        }

        if (requestText.length > 12000) {
            statusMessage.textContent = "Your request must not exceed 12,000 characters.";
            clientRequest.focus();
            return;
        }

        analyzeButton.disabled = true;
        analyzeButton.textContent = "◌  Analyzing your request...";
        statusMessage.textContent = "BriefReady AI is analyzing your project requirements. Please wait.";
        resultsContainer.replaceChildren();
        resultsContainer.hidden = true;

        try {
            const response = await fetch("api/analyze.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    client_request: requestText
                })
            });

            // Read text first so HTML/PHP errors can be identified.
            const responseText = await response.text();
            let result;

            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error("Invalid server response:", responseText);
                throw new Error("Server returned invalid JSON. Check the PHP error in XAMPP.");
            }

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Unable to analyze your request.");
            }

            if (!result.data) {
                throw new Error("The server returned no analysis data.");
            }

            displayResults(result.data);
            statusMessage.textContent ="✓ Your project analysis is ready.";
            resultsContainer.scrollIntoView({behavior: "smooth", block: "start"}
            );

        } catch (error) {
            console.error("BriefReady error:", error);
            statusMessage.textContent = error.message || "Something went wrong. Please try again.";
        } finally {
            analyzeButton.disabled = false;
            analyzeButton.innerHTML =
                "<span>✦</span><span>Analyze Request</span>" +
                "<span class='button-arrow'>→</span>";
        }
    });
});