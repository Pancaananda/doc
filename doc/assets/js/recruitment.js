// DOC Recruitment Form - Language Switching & Form Validation
// Copyright © 2026 iMe San Andreas Department of Corrections & Rehabilitation

// Language Switching
let currentLang = 'en';

function setLang(lang) {
    currentLang = lang;
    document.querySelectorAll('[data-id]').forEach(el => {
        if (lang === 'id') {
            el.textContent = el.getAttribute('data-id');
        } else {
            el.textContent = el.getAttribute('data-en');
        }
    });
    
    // Update button states
    document.getElementById('btnID').classList.toggle('active', lang === 'id');
    document.getElementById('btnEN').classList.toggle('active', lang === 'en');
    
    // Update placeholders
    const placeholders = {
        id: {
            'Los Santos': 'cth: Los Santos',
            'email': 'email.anda@example.com',
            'address': 'Alamat tempat tinggal Anda saat ini',
            'arrested': 'Jelaskan detail penangkapan...',
            'criminal': 'Jelaskan detail...',
            'additional_criminal': 'Jika ada, berikan detail tambahan...',
            'know_doc': 'Bagikan pemahaman Anda tentang misi dan tanggung jawab DOC...',
            'why_join': 'Jelaskan motivasi Anda bergabung dengan DOC...',
            'confidence': 'Sorot kekuatan dan kualifikasi Anda...',
            'recidivism': 'Bagikan pendekatan Anda dalam rehabilitasi dan pencegahan residivisme...',
            'qualifications': 'Sebutkan keahlian khusus, sertifikasi, atau kualifikasi...',
            'discord': 'username#1234',
            'real_name': 'Nama asli Anda',
            'hours': 'Contoh: 18:00 - 23:59',
            'ooc': 'Organisasi, komunitas, atau kegiatan OOC yang Anda ikuti...',
            'other_city': 'Peran atau tanggung jawab di server RP lain...',
            'phone': '555-0100'
        },
        en: {
            'Los Santos': 'e.g., Los Santos',
            'email': 'your.email@example.com',
            'address': 'Your current residential address',
            'arrested': 'Provide details about the arrest...',
            'criminal': 'Provide details...',
            'additional_criminal': 'If applicable, provide any additional details...',
            'know_doc': 'Share your understanding of DOC\'s mission and responsibilities...',
            'why_join': 'Explain your motivation for joining DOC...',
            'confidence': 'Highlight your strengths and qualifications...',
            'recidivism': 'Share your approach to rehabilitation and recidivism prevention...',
            'qualifications': 'List any special skills, certifications, or qualifications...',
            'discord': 'username#1234',
            'real_name': 'Your real name',
            'hours': 'Example: 18:00 - 23:59',
            'ooc': 'Any OOC organizations, communities, or activities you\'re involved in...',
            'other_city': 'Any roles or responsibilities in other RP servers...',
            'phone': '555-0100'
        }
    };
    
    // Update form validation message
    window.validationMsg = lang === 'id' 
        ? 'Harap isi semua kolom yang wajib diisi (ditandai dengan *)' 
        : 'Please fill in all required fields marked with *';
}

// Show/hide conditional fields based on radio button selection
function showField(fieldId) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.classList.add('show');
        field.style.display = 'block';
    }
}

function hideField(fieldId) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.classList.remove('show');
        field.style.display = 'none';
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('recruitmentForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ef4444';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert(window.validationMsg || 'Harap isi semua kolom yang wajib diisi (ditandai dengan *)');
            }
        });
    }
    
    // Initialize conditional fields - hide them by default
    const conditionalFields = document.querySelectorAll('.conditional-field');
    conditionalFields.forEach(field => {
        field.style.display = 'none';
    });
    
    // Set up event listeners for radio buttons that control conditional fields
    const arrestedRadios = document.querySelectorAll('input[name="arrested_before"]');
    arrestedRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'Yes') {
                showField('arrest_explanation_field');
            } else {
                hideField('arrest_explanation_field');
            }
        });
    });
    
    const criminalRadios = document.querySelectorAll('input[name="criminal_relationship"]');
    criminalRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'Yes') {
                showField('criminal_details_field');
            } else {
                hideField('criminal_details_field');
            }
        });
    });
    
    // Initialize with English
    window.validationMsg = 'Please fill in all required fields marked with *';
    
    // Set default language to English
    setLang('en');
});

