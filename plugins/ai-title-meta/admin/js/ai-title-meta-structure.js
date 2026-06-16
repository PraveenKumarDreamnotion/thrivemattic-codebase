jQuery(document).ready(function($) {
    function addElement(type) {
        var $select = $('.' + type + '-structure-element');
        var $input = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure');
        var element = $select.val();

        if (!element) return;

        // Check if %ai_generated% already exists
        if (element === '%ai_generated%' && $input.val().includes('%ai_generated%')) {
            alert('AI Generated element can only be used once');
            return;
        }

        var currentStructure = $input.val();
        var newStructure = currentStructure + (currentStructure ? ' ' : '') + element;
        $input.val(newStructure);
        updateAvailableCharacters(type);
        $select.val(''); // Reset select
        updatePreview(type);
    }

    $('.add-title-element').on('click', function() {
        addElement('title');
    });

    $('.add-description-element').on('click', function() {
        addElement('description');
    });

    function updateAvailableCharacters(type) {
        var $input = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure');
        var $limit = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'description') + '_char_limit');
        var $display = $('#' + type + '-available-characters');
        
        var structure = $input.val();
        var limit = parseInt($limit.val());
        
        // Calculate static characters (excluding %ai_generated%)
        var staticChars = structure.replace(/%ai_generated%/g, '').length;
        var available = limit - staticChars;
        
        $display.text(available);
        $display.toggleClass('warning', available < 10);
        
        // Validate structure
        if (!structure.includes('%ai_generated%')) {
            $input.addClass('error');
            $display.addClass('error');
        } else {
            $input.removeClass('error');
            $display.removeClass('error');
        }
    }

    // Update the updatePreview function
    function updatePreview(type) {
        var $input = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure');
        var $preview = $('#' + type + '-preview');
        var $count = $('#' + type + '-preview-count');
        
        var structure = $input.val();
        var preview = structure
            .replace(/%site_name%/g, $('#preview-site-name').val() || 'Example Site')
            .replace(/%page_name%/g, $('#preview-page-name').val() || 'Sample Page')
            .replace(/%category%/g, $('#preview-category').val() || 'Sample Category')
            .replace(/%ai_generated%/g, $('#preview-ai-content').val() || '[AI Content]');
        
        $preview.text(preview);
        $count.text(preview.length);
        
        // Add warning class if over limit
        var limit = type === 'title' ? 
            $('#ai_title_meta_title_char_limit').val() : 
            $('#ai_title_meta_description_char_limit').val();
        
        $count.toggleClass('over-limit', preview.length > limit);
    }

    // Add event listeners for preview customization
    $('#preview-site-name, #preview-page-name, #preview-category, #preview-ai-content').on('input', function() {
        updatePreview('title');
        updatePreview('description');
    });

    // Monitor input changes
    $('#ai_title_meta_title_structure, #ai_title_meta_title_char_limit').on('input', function() {
        updateAvailableCharacters('title');
        updatePreview('title');
    });

    $('#ai_title_meta_meta_description_structure, #ai_title_meta_description_char_limit').on('input', function() {
        updateAvailableCharacters('description');
        updatePreview('description');
    });

    // Initial update
    updateAvailableCharacters('title');
    updateAvailableCharacters('description');

    // Initial preview update
    updatePreview('title');
    updatePreview('description');

    // Add clear/reset buttons
    $('.structure-builder').each(function() {
        var $builder = $(this);
        var type = $builder.find('select').hasClass('title-structure-element') ? 'title' : 'description';
        
        $builder.append(
            '<button type="button" class="button reset-structure">Reset</button>' +
            '<button type="button" class="button clear-structure">Clear</button>'
        );

        // Reset handler
        $builder.find('.reset-structure').on('click', function() {
            var defaultValue = type === 'title' ? 
                '%site_name% | %page_name% | %ai_generated%' : 
                '%ai_generated%';
            $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure').val(defaultValue);
            updateAvailableCharacters(type);
            updatePreview(type);
        });

        // Clear handler
        $builder.find('.clear-structure').on('click', function() {
            $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure').val('');
            updateAvailableCharacters(type);
            updatePreview(type);
        });
    });

    // Structure validation
    function validateStructure(type) {
        var $input = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure');
        var structure = $input.val();
        var errors = [];
        
        // Required %ai_generated%
        if (!structure.includes('%ai_generated%')) {
            errors.push('Must include %ai_generated%');
        }
        
        // Check separators
        var separators = (structure.match(/\||-/g) || []).length;
        if (separators > 2) {
            errors.push('Too many separators (max 2)');
        }

        // Check for duplicate variables
        var vars = ['%site_name%', '%page_name%', '%category%', '%ai_generated%'];
        vars.forEach(function(v) {
            if ((structure.match(new RegExp(v, 'g')) || []).length > 1) {
                errors.push('Duplicate variable: ' + v);
            }
        });

        // Additional validation rules
        // Check for proper separator spacing
        var separatorRegex = /(\||-)(?!\s)|(?<!\s)(\||-)|\s(\||-)(?!\s)|(?<!\s)(\||-)(?=\s)/g;
        if (separatorRegex.test(structure)) {
            errors.push('Separators must have spaces before and after');
        }

        // Check for consecutive separators
        if (/(\s*[|-]\s*){2,}/.test(structure)) {
            errors.push('Cannot have consecutive separators');
        }

        // Check if structure starts/ends with separator
        if (/^[\s|-]|[\s|-]$/.test(structure)) {
            errors.push('Structure cannot start or end with a separator');
        }

        // Display errors if any
        var $errorDisplay = $('#' + type + '-structure-errors');
        if (!$errorDisplay.length) {
            $input.after('<div id="' + type + '-structure-errors" class="structure-errors"></div>');
            $errorDisplay = $('#' + type + '-structure-errors');
        }

        if (errors.length) {
            $errorDisplay.html('<ul class="error-list"><li>' + errors.join('</li><li>') + '</li></ul>');
            $input.addClass('has-errors');
        } else {
            $errorDisplay.empty();
            $input.removeClass('has-errors');
        }

        return errors.length === 0;
    }

    // Add validation to existing update functions
    function updateStructure(type) {
        updateAvailableCharacters(type);
        updatePreview(type);
        validateStructure(type);
    }

    // Update existing event listeners to use new updateStructure function
    $('#ai_title_meta_title_structure, #ai_title_meta_title_char_limit').on('input', function() {
        updateStructure('title');
    });

    $('#ai_title_meta_meta_description_structure, #ai_title_meta_description_char_limit').on('input', function() {
        updateStructure('description');
    });

    // Add form submission validation
    $('form').on('submit', function(e) {
        var titleValid = validateStructure('title');
        var descValid = validateStructure('description');

        if (!titleValid || !descValid) {
            e.preventDefault();
            alert('Please fix the structure errors before saving.');
        }
    });

    // Initial validation
    validateStructure('title');
    validateStructure('description');

    // Add drag-drop functionality
    function initDragDrop(type) {
        var $input = $('#ai_title_meta_' + (type === 'title' ? 'title' : 'meta_description') + '_structure');
        var $container = $('<div class="structure-elements"></div>');
        
        // Convert structure to draggable elements
        function updateDraggableElements() {
            $container.empty();
            var elements = $input.val().split(' ');
            
            elements.forEach(function(element) {
                if (element) {
                    var $elem = $('<div class="draggable-element">' + element + '</div>')
                        .attr('draggable', true)
                        .on('dragstart', handleDragStart)
                        .on('dragend', handleDragEnd)
                        .on('dragover', handleDragOver)
                        .on('drop', handleDrop);
                    $container.append($elem);
                }
            });
        }

        function handleDragStart(e) {
            $(this).addClass('dragging');
            e.originalEvent.dataTransfer.setData('text/plain', $(this).index());
        }

        function handleDragEnd() {
            $(this).removeClass('dragging');
        }

        function handleDragOver(e) {
            e.preventDefault();
        }

        function handleDrop(e) {
            e.preventDefault();
            var fromIndex = e.originalEvent.dataTransfer.getData('text/plain');
            var toIndex = $(this).index();
            
            var elements = $input.val().split(' ');
            var element = elements.splice(fromIndex, 1)[0];
            elements.splice(toIndex, 0, element);
            
            $input.val(elements.join(' '));
            updateDraggableElements();
            updateStructure(type);
        }

        // Insert container after input
        $input.after($container);
        updateDraggableElements();

        // Update draggable elements when input changes
        $input.on('input', updateDraggableElements);
    }

    // Initialize drag-drop
    initDragDrop('title');
    initDragDrop('description');

    // Add function to apply structure to generated content
    function applyStructure(content, type) {
        var structure = type === 'title' ? 
            $('#ai_title_meta_title_structure').val() : 
            $('#ai_title_meta_meta_description_structure').val();
        
        // Replace %ai_generated% with the actual AI content
        var result = structure.replace('%ai_generated%', content);
        
        // Replace other variables with actual content
        result = result
            .replace(/%site_name%/g, $('input[name="blogname"]').val() || window.siteName || '')
            .replace(/%page_name%/g, $('#title').val() || '')
            .replace(/%category%/g, $('#category-' + $('#post_ID').val()).text() || '');
        
        // Clean up any double spaces and trim
        return result.replace(/\s+/g, ' ').trim();
    }

    // Add function to calculate available characters for AI content
    function getAvailableCharacters(type) {
        var structure = type === 'title' ? 
            $('#ai_title_meta_title_structure').val() : 
            $('#ai_title_meta_meta_description_structure').val();
        
        var limit = type === 'title' ? 
            parseInt($('#ai_title_meta_title_char_limit').val()) : 
            parseInt($('#ai_title_meta_description_char_limit').val());
        
        // Calculate static characters (excluding %ai_generated%)
        var staticChars = structure.replace(/%ai_generated%/g, '').length;
        return limit - staticChars;
    }
}); 