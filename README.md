# BriefReady - AI-Powered Client Requirement Analysis & Project Brief Generator
BriefReady is an AI-powered web application that transforms vague, incomplete, or unstructured client project requests into clear and structured project briefs. It helps developers understand client expectations by identifying confirmed requirements, unclear requirements and missing information. It also generates prioritised clarification questions and a deliverables checklist to reduce misunderstandings before starting development.

# Live Demo: https://briefready-ai.freehosting.dev/
# GitHub Repository: https://github.com/santoshhinduja-15/BriefReady

# Problem Statement
Clients often describe their project ideas in vague or incomplete language. Developers may struggle to understand the exact requirements, identify missing details, and determine the expected deliverables. Miscommunication at the beginning of a project can lead to incorrect implementations, unnecessary revisions, delays, and wasted effort.

## Our Solution
- BriefReady uses AI to analyse client project descriptions and convert them into structured, developer-friendly project briefs.
- Instead of treating every client statement as a confirmed requirement, BriefReady separates explicitly mentioned information from ambiguous and missing details.
- This helps developers ask the right questions before beginning development.

## Key Features
- AI-Powered Requirement Analysis: Analyses client project descriptions using Gemini AI.
- Confirmed Requirements: Identifies requirements explicitly mentioned by the client.
- Unclear Requirements: Highlights requirements that need further clarification.
- Missing Information: Identifies important details that the client has not provided.
- Prioritised Clarification Questions: Generates questions to help developers clarify project expectations.
- Deliverables Checklist: Creates a checklist of expected project deliverables.
- Draft Project Brief: Generates a structured project brief based on the client's description.
- Evidence-Based Analysis: Includes original client statements as supporting evidence for identified requirements.
- Editable Project Brief: Allows users to edit and customise the generated brief.
- Copy Functionality: Makes it easy to copy the generated project brief.

# Technology Stack
## Frontend
- HTML5
- CSS3
- Bootstrap
- JavaScript
- Fetch API

## Backend
- PHP
- PHP cURL

## AI Integration
- Google Gemini API
- Gemini Interactions API

## Data Format
- JSON

## Tools and Platforms
- Visual Studio Code
- XAMPP
- Git
- GitHub
- InfinityFree Hosting

## How It Works
1. Enter Project Description: The user pastes a client's project request into BriefReady.
2. AI Analysis: The application sends the description to the backend for AI-powered analysis.
3. Requirement Classification: The AI identifies confirmed, unclear, and missing requirements.
4. Clarification Questions: BriefReady generates prioritised questions to resolve uncertainties.
5. Deliverables Checklist: A checklist of expected deliverables is generated.
6. Generate Project Brief: The application creates a structured project brief.
7. Review and Edit: The user can review, edit, and copy the generated brief.

## Installation and Setup
Follow these steps to run BriefReady locally.
1. Clone the Repository: git clone https://github.com/santoshhinduja-15/BriefReady.git
2. Move the Project: Move the cloned project folder into your XAMPP htdocs directory.
3. Configure the Environment
- Create a .env file in the project root directory.
- Add your Gemini API key: GEMINI_API_KEY=YOUR_GEMINI_API_KEY

4. Obtain a Gemini API Key
- Get your API key from Google AI Studio: https://aistudio.google.com/apikey

5. Start XAMPP: Start Apache from the XAMPP Control Panel.

6. Open the Application
- Visit: http://localhost/BriefReady/index.html
- You can now enter a client project description and generate a structured project brief.

## Security
- The Gemini API key is stored in the server-side .env file.
- API credentials are not included in frontend JavaScript.
- The .env file is excluded from Git tracking.
- The .htaccess file restricts direct access to environment configuration files.

Important: Never upload your actual .env file or expose your Gemini API key publicly.

## Future Enhancements
The following improvements are planned for future development
- Evidence Validation: Improve validation of AI-identified requirements against the original client description.
- Prioritised Clarification Questions: Enhance question prioritisation based on project impact and importance.
- Advanced Editing and Checklist Management: Introduce improved editing controls and interactive deliverables checklist management.

## Hackathon Project
Event: CodeCrafters India 2026 National Hackathon
Hackathon: HackWithPune
Team Name: WebsiteBuilders
Project Name: BriefReady

## Acknowledgement
BriefReady was developed as a hackathon project to address the challenge of understanding incomplete client requirements and improving communication between clients and developers. Turning vague ideas into clear project briefs.
