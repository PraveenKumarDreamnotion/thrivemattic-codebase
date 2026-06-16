jQuery(document).ready(function($) {
    // Set minimum date for "From Date" to today
    const today = new Date().toISOString().split('T')[0];
    $('#tsc-date-from').attr('min', today);
    
    // Validate "From Date" on change
    $('#tsc-date-from').on('change', function() {
        const selectedDate = new Date($(this).val());
        const currentDate = new Date();
        
        // Reset time part for accurate date comparison
        currentDate.setHours(0, 0, 0, 0);
        
        if (selectedDate < currentDate) {
            alert('Please select a future date');
            $(this).val('');
        }
        
        // Update minimum date for "Till Date"
        if ($(this).val()) {
            $('#tsc-date-till').attr('min', $(this).val());
        }
    });

    // Calculate total days between two dates
    function calculateDaysBetween(fromDate, tillDate) {
        const from = new Date(fromDate);
        const till = new Date(tillDate);
        const diffTime = Math.abs(till - from);
        return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // +1 to include both start and end dates
    }

    $('#tsc-social-form').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const resultDiv = $('#tsc-result');
        
        // Collect form data
        const formData = {};
        form.serializeArray().forEach(item => {
            if (!item.name.startsWith('contact[')) { // Exclude contact information
                const keys = item.name.match(/([^\[\]]+)/g);
                let current = formData;
                
                // Handle array notation in form field names
                keys.forEach((key, i) => {
                    if (i === keys.length - 1) {
                        // Check if the field name ends with [] (array notation)
                        if (item.name.endsWith('[]')) {
                            if (!current[key]) {
                                current[key] = [];
                            }
                            current[key].push(item.value);
                        } else {
                            current[key] = item.value;
                        }
                    } else {
                        current[key] = current[key] || {};
                        current = current[key];
                    }
                });
            }
        });

        // Ensure arrays exist even if no checkboxes are selected
        formData.social = formData.social || {};
        formData.social.platforms = formData.social.platforms || [];
        formData.social.preferences = formData.social.preferences || [];

        // Calculate total posts required
        const totalDays = calculateDaysBetween(formData.social.date_from, formData.social.date_till);
        const postsPerDay = 1; // Fixed value instead of reading from form
        const totalPosts = totalDays * postsPerDay;

        // Show loading state
        resultDiv.show().html('<div class="tsc-loading">Generating ' + totalPosts + ' posts...</div>');

        // Log the data being sent to OpenAI (excluding contact information)
        console.log('Data being sent to OpenAI:', formData);

        // Prepare the prompt for OpenAI
        const prompt = `Generate ${totalPosts} social media posts (${postsPerDay} posts per day for ${totalDays} days) for a business with the following details:

Business Details:
- Company: ${formData.business.company}
- Description: ${formData.business.description || 'N/A'}
- Mission: ${formData.business.mission || 'N/A'}
- USP: ${formData.business.usp || 'N/A'}

Audience & Brand:
- Target Audience: ${formData.audience.profile || 'N/A'}
- Pain Points: ${formData.audience.pain_points || 'N/A'}
- Brand Personality: ${formData.brand.personality || 'N/A'}
- Brand Voice: ${formData.brand.voice || 'N/A'}

Content Requirements:
- Selected Platforms: ${formData.social.platforms.length > 0 ? formData.social.platforms.join(', ') : 'All platforms'}
- Content Types: ${formData.social.preferences.length > 0 ? formData.social.preferences.join(', ') : 'All types'}
- Posts per Day: ${postsPerDay}
- Date Range: ${formData.social.date_from} to ${formData.social.date_till}

STRICT FORMAT REQUIREMENTS:
1. Each day MUST start with "📅 " followed by date in YYYY-MM-DD format
2. Each post MUST start with a number followed by a platform in brackets
3. Each post MUST end with 2-3 relevant hashtags
4. Leave exactly ONE blank line between days
5. Generate EXACTLY ${postsPerDay} posts for each date

Example Format:
📅 2024-01-01
1. [Facebook] Engaging post content here #hashtag1 #hashtag2
2. [LinkedIn] Professional post content here #business #growth

📅 2024-01-02
1. [Instagram] Visual post description here #visual #brand
2. [Twitter] Concise message here #trending #industry

Required Dates:
${Array.from({length: totalDays}, (_, i) => {
    const date = new Date(formData.social.date_from);
    date.setDate(date.getDate() + i);
    return date.toISOString().split('T')[0];
}).join('\n')}`;

        // Make OpenAI API call
        $.ajax({
            url: 'https://api.openai.com/v1/chat/completions',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer ' + tscPublic.apiKey,
                'Content-Type': 'application/json'
            },
            data: JSON.stringify({
                model: 'gpt-3.5-turbo-16k',
                messages: [
                    {
                        role: 'system',
                        content: 'You are a social media content expert. Create engaging, platform-specific posts that align with the brand voice and resonate with the target audience. You MUST generate EXACTLY the requested number of posts per day for EVERY date in the provided range. Number posts sequentially starting from 1.'
                    },
                    {
                        role: 'user',
                        content: prompt
                    }
                ],
                temperature: 0.7,
                max_tokens: 8000,
                presence_penalty: 0.6,
                frequency_penalty: 0.8
            }),
            success: function(response) {
                console.log('OpenAI Response:', response);
                if (response.choices && response.choices[0] && response.choices[0].message) {
                    const content = response.choices[0].message.content;
                    
                    // Parse the content and store it globally
                    window.calendarData = parseContentToCalendarData(content);
                    
                    // Generate and display the calendar
                    const calendarHtml = generateCalendarView(content, formData.social.date_from, formData.social.date_till, postsPerDay);
                    
                    // Show both calendar and export button
                    resultDiv.html(calendarHtml);
                    resultDiv.show(); // Make sure the result div is visible
                    $('.tsc-export-container').show(); // Explicitly show the export container
                    
                    // Initialize calendar navigation
                    initializeCalendarNavigation();
                } else {
                    resultDiv.html('<div class="tsc-error">Error: Invalid response format</div>');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('OpenAI API Error:', textStatus, errorThrown);
                resultDiv.html('<div class="tsc-error">Error generating content: ' + textStatus + '</div>');
            }
        });
    });

    // Add validation for maximum posts
    $('#tsc-date-till').on('change', function() {
        const fromDate = new Date(document.getElementById('tsc-date-from').value);
        const tillDate = new Date(this.value);
        const days = Math.floor((tillDate - fromDate) / (1000 * 60 * 60 * 24)) + 1;
        
        if (days > 50) {  // Changed from 40 to 50
            alert('Maximum date range is 50 days. Please adjust your selection.');
            this.value = '';
        }
    });

    $('#tsc-posts-per-day').on('change', function() {
        const fromDate = $('#tsc-date-from').val();
        const tillDate = $('#tsc-date-till').val();
        const postsPerDay = parseInt($(this).val());
        
        if (fromDate && tillDate) {
            const totalDays = calculateDaysBetween(fromDate, tillDate);
            const totalPosts = totalDays * postsPerDay;
            
            if (totalPosts > 40) {
                alert('Total posts cannot exceed 40. Please adjust the date range or posts per day.');
                $(this).val('1');
            }
        }
    });

    // Function to generate calendar view
    function generateCalendarView(content, startDate, endDate, postsPerDay) {
        window.calendarData = parseContentToCalendarData(content); // Store calendar data globally
        const currentDate = new Date(startDate);
        const monthData = generateMonthData(currentDate, window.calendarData);
        
        const html = renderCalendarHTML(monthData, startDate, endDate);
        
        // Initialize calendar navigation after rendering
        setTimeout(initializeCalendarNavigation, 0);
        
        return html;
    }

    function parseContentToCalendarData(content) {
        const dateRegex = /📅\s*(\d{4}-\d{2}-\d{2})\s*([\s\S]*?)(?=📅|$)/g;
        const calendarData = {};
        let match;
        
        while ((match = dateRegex.exec(content)) !== null) {
            const date = match[1];
            const postsContent = match[2].trim();
            const posts = postsContent
                .split(/\d+\./)
                .map(post => post.trim())
                .filter(post => post);
                
            calendarData[date] = posts;
        }
        
        return calendarData;
    }

    function generateMonthData(date, calendarData) {
        const year = date.getFullYear();
        const month = date.getMonth();
        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        
        const monthData = {
            year,
            month,
            firstDay,
            daysInMonth,
            weeks: []
        };
        
        let currentWeek = [];
        
        // Add empty cells for days before the first of the month
        for (let i = 0; i < firstDay; i++) {
            currentWeek.push({ type: 'empty' });
        }
        
        // Add days of the month
        for (let day = 1; day <= daysInMonth; day++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const posts = calendarData[dateStr] || [];
            
            currentWeek.push({
                type: 'day',
                day,
                date: dateStr,
                posts,
                hasContent: posts.length > 0
            });
            
            if (currentWeek.length === 7) {
                monthData.weeks.push(currentWeek);
                currentWeek = [];
            }
        }
        
        // Add empty cells for remaining days
        if (currentWeek.length > 0) {
            while (currentWeek.length < 7) {
                currentWeek.push({ type: 'empty' });
            }
            monthData.weeks.push(currentWeek);
        }
        
        return monthData;
    }

    function renderCalendarHTML(monthData, startDate, endDate) {
        const monthNames = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        
        let html = `
            <div class="tsc-calendar-view">
                <div class="tsc-calendar-header">
                    <button class="tsc-prev-month">&lt;</button>
                    <h2 class="tsc-current-month">${monthNames[monthData.month]} ${monthData.year}</h2>
                    <button class="tsc-next-month">&gt;</button>
                </div>
                <div class="tsc-weekdays">
                    <div>Sun</div>
                    <div>Mon</div>
                    <div>Tue</div>
                    <div>Wed</div>
                    <div>Thu</div>
                    <div>Fri</div>
                    <div>Sat</div>
                </div>
                <div class="tsc-calendar-grid">
        `;
        
        monthData.weeks.forEach(week => {
            week.forEach(day => {
                if (day.type === 'empty') {
                    html += '<div class="tsc-calendar-day"></div>';
                } else {
                    const classes = ['tsc-calendar-day'];
                    if (day.hasContent) classes.push('has-posts');
                    
                    // Properly escape the posts data for the data attribute
                    const postsJson = day.hasContent ? JSON.stringify(day.posts).replace(/"/g, '&quot;') : '';
                    
                    html += `
                        <div class="${classes.join(' ')}" 
                             data-date="${day.date}" 
                             data-posts="${postsJson}">
                            <div class="tsc-date-number">${day.day}</div>
                            ${day.hasContent ? `
                                <div class="tsc-post-count">
                                    ${day.posts.length} post${day.posts.length !== 1 ? 's' : ''}
                                </div>
                            ` : ''}
                        </div>
                    `;
                }
            });
        });
        
        // Close the calendar grid and view divs
        html += `
                </div>
            </div>
            <!-- Add export button -->
            <div class="tsc-export-container">
                <button id="tsc-export-csv" class="tsc-export-btn">Export to CSV</button>
            </div>
        `;
        
        return html;
    }

    // Update the click handler
    $(document).on('click', '.tsc-calendar-day.has-posts', function() {
        const date = $(this).data('date');
        const postsData = $(this).data('posts');
        
        // Check if posts data exists before showing modal
        if (postsData) {
            showPostsModal(date, postsData);
        }
    });

    function showPostsModal(date, posts) {
        // Ensure posts is an array
        const postsArray = Array.isArray(posts) ? posts : [];
        
        const modalContent = `
            <div class="tsc-post-modal-header">
                <h3>Posts for ${date}</h3>
                <span class="tsc-close-modal">&times;</span>
            </div>
            <div class="tsc-post-modal-body">
                ${postsArray.map((post, index) => `
                    <div class="tsc-post-item">
                        <div class="tsc-post-number">Post ${index + 1}</div>
                        <div class="tsc-post-content">${post}</div>
                    </div>
                `).join('')}
            </div>
        `;
        
        $('.tsc-post-full').html(modalContent);
        $('.tsc-post-modal').fadeIn();
    }

    // Close modal when clicking outside or on close button
    $(document).on('click', '.tsc-post-modal, .tsc-close-modal', function(e) {
        if ($(e.target).hasClass('tsc-post-modal') || $(e.target).hasClass('tsc-close-modal')) {
            $('.tsc-post-modal').fadeOut();
        }
    });

    // Add these functions after the existing calendar-related functions
    function initializeCalendarNavigation() {
        let currentDate = new Date();
        
        // Handle next month click
        $(document).on('click', '.tsc-next-month', function() {
            currentDate.setMonth(currentDate.getMonth() + 1);
            updateCalendarView(currentDate);
        });

        // Handle previous month click
        $(document).on('click', '.tsc-prev-month', function() {
            currentDate.setMonth(currentDate.getMonth() - 1);
            updateCalendarView(currentDate);
        });
    }

    function updateCalendarView(date) {
        // Update month display
        const monthNames = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        $('.tsc-current-month').text(`${monthNames[date.getMonth()]} ${date.getFullYear()}`);
        
        // Get the calendar data for the new month
        const monthData = generateMonthData(date, window.calendarData || {});
        
        // Clear existing calendar grid
        $('.tsc-calendar-grid').empty();
        
        // Render new calendar days
        monthData.weeks.forEach(week => {
            week.forEach(day => {
                if (day.type === 'empty') {
                    $('.tsc-calendar-grid').append('<div class="tsc-calendar-day"></div>');
                } else {
                    const classes = ['tsc-calendar-day'];
                    if (day.hasContent) classes.push('has-posts');
                    
                    const postsJson = day.hasContent ? JSON.stringify(day.posts).replace(/"/g, '&quot;') : '';
                    
                    $('.tsc-calendar-grid').append(`
                        <div class="${classes.join(' ')}" 
                             data-date="${day.date}" 
                             data-posts="${postsJson}">
                            <div class="tsc-date-number">${day.day}</div>
                            ${day.hasContent ? `
                                <div class="tsc-post-count">
                                    ${day.posts.length} post${day.posts.length !== 1 ? 's' : ''}
                                </div>
                            ` : ''}
                        </div>
                    `);
                }
            });
        });
    }

    function parseOpenAIResponse(content) {
        const days = content.split('📅').filter(day => day.trim());
        const parsedData = {};
        
        days.forEach(day => {
            const lines = day.trim().split('\n');
            const date = lines[0].trim();
            const posts = lines.slice(1)
                .filter(line => line.trim() && /^\d+\./.test(line.trim()))
                .map(post => post.trim());
                
            if (date && posts.length > 0) {
                parsedData[date] = posts;
            }
        });
        
        return parsedData;
    }

    // Add this function to handle CSV export
    function exportToCSV(calendarData) {
        // CSV header
        let csvContent = 'Date,Platform,Content,Hashtags\n';
        
        // Sort dates to ensure chronological order
        const sortedDates = Object.keys(calendarData).sort();
        
        // Generate CSV content
        sortedDates.forEach(date => {
            const dayPosts = calendarData[date];
            if (Array.isArray(dayPosts)) {
                dayPosts.forEach(post => {
                    // Extract platform from [Platform] format
                    const platformMatch = post.match(/\[(.*?)\]/);
                    const platform = platformMatch ? platformMatch[1] : '';
                    
                    // Extract content (remove platform prefix and hashtags)
                    let content = post.replace(/^\d+\.\s*\[.*?\]\s*/, '');
                    
                    // Extract hashtags
                    const hashtags = (content.match(/#\w+/g) || []).join(' ');
                    
                    // Remove hashtags from content
                    content = content.replace(/#\w+/g, '').trim();
                    
                    // Escape fields and add to CSV
                    const escapedContent = `"${content.replace(/"/g, '""')}"`;
                    const escapedHashtags = `"${hashtags.replace(/"/g, '""')}"`;
                    
                    csvContent += `${date},${platform},${escapedContent},${escapedHashtags}\n`;
                });
            }
        });
        
        // Create and trigger download
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'social_media_calendar.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Add click handler for export button
    $(document).on('click', '#tsc-export-csv', function() {
        if (window.calendarData) {
            exportToCSV(window.calendarData);
        } else {
            alert('No calendar data available to export.');
        }
    });
}); 