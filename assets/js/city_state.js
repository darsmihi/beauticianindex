/**
 * Indian States and Districts Data
 */
const IN_CITIES = {
    "Andaman and Nicobar Islands": ["Nicobar", "North and Middle Andaman", "South Andaman"],
    "Andhra Pradesh": ["Anantapur", "Chittoor", "East Godavari", "Guntur", "Krishna", "Kurnool", "Prakasam", "Srikakulam", "Sri Potti Sriramulu Nellore", "Visakhapatnam", "Vizianagaram", "West Godavari", "YSR District, Kadapa (Cuddapah)"],
    "Arunachal Pradesh": ["Anjaw", "Changlang", "Dibang Valley", "East Kameng", "East Siang", "Kra Daadi", "Kurung Kumey", "Lohit", "Longding", "Lower Dibang Valley", "Lower Subansiri", "Namsai", "Papum Pare", "Siang", "Tawang", "Tirap", "Upper Siang", "Upper Subansiri", "West Kameng", "West Siang"],
    "Assam": ["Baksa", "Barpeta", "Biswanath", "Bongaigaon", "Cachar", "Charaideo", "Chirang", "Darrang", "Dhemaji", "Dhubri", "Dibrugarh", "Dima Hasao (North Cachar Hills)", "Goalpara", "Golaghat", "Hailakandi", "Hojai", "Jorhat", "Kamrup", "Kamrup Metropolitan", "Karbi Anglong", "Karimganj", "Kokrajhar", "Lakhimpur", "Majuli", "Morigaon", "Nagaon", "Nalbari", "Sivasagar", "Sonitpur", "South Salmara-Mankachar", "Tinsukia", "Udalguri", "West Karbi Anglong"],
    "Bihar": ["Araria", "Arwal", "Aurangabad", "Banka", "Begusarai", "Bhagalpur", "Bhojpur", "Buxar", "Darbhanga", "East Champaran (Motihari)", "Gaya", "Gopalganj", "Jamui", "Jehanabad", "Kaimur (Bhabua)", "Katihar", "Khagaria", "Kishanganj", "Lakhisarai", "Madhepura", "Madhubani", "Munger (Monghyr)", "Muzaffarpur", "Nalanda", "Nawada", "Patna", "Purnia (Purnea)", "Rohtas", "Saharsa", "Samastipur", "Saran", "Sheikhpura", "Sheohar", "Sitamarhi", "Siwan", "Supaul", "Vaishali", "West Champaran"],
    "Chandigarh": ["Chandigarh"],
    "Chhattisgarh": ["Balod", "Baloda Bazar", "Balrampur", "Bastar", "Bemetara", "Bijapur", "Bilaspur", "Dantewada (South Bastar)", "Dhamtari", "Durg", "Gariyaband", "Janjgir-Champa", "Jashpur", "Kabirdham (Kawardha)", "Kanker (North Bastar)", "Kondagaon", "Korba", "Korea (Koriya)", "Mahasamund", "Mungeli", "Narayanpur", "Raigarh", "Raipur", "Rajnandgaon", "Sukma", "Surajpur", "Surguja"],
    "Dadra and Nagar Haveli and Daman and Diu": ["Dadra and Nagar Haveli", "Daman", "Diu"],
    "Delhi": ["Central Delhi", "East Delhi", "New Delhi", "North Delhi", "North East Delhi", "North West Delhi", "Shahdara", "South Delhi", "South East Delhi", "South West Delhi", "West Delhi"],
    "Goa": ["North Goa", "South Goa"],
    "Gujarat": ["Ahmedabad", "Amreli", "Anand", "Aravalli", "Banaskantha (Palanpur)", "Bharuch", "Bhavnagar", "Botad", "Chhota Udepur", "Dahod", "Dangs (Ahwa)", "Devbhoomi Dwarka", "Gandhinagar", "Gir Somnath", "Jamnagar", "Junagadh", "Kachchh", "Kheda (Nadiad)", "Mahisagar", "Mehsana", "Morbi", "Narmada (Rajpipla)", "Navsari", "Panchmahal (Godhra)", "Patan", "Porbandar", "Rajkot", "Sabarkantha (Himmatnagar)", "Surat", "Surendranagar", "Tapi (Vyara)", "Vadodara"],
    "Haryana": ["Ambala", "Bhiwani", "Charkhi Dadri", "Faridabad", "Fatehabad", "Gurugram (Gurgaon)", "Hisar", "Jhajjar", "Jind", "Kaithal", "Karnal", "Kurukshetra", "Mahendragarh", "Nuh", "Palwal", "Panchkula", "Panipat", "Rewari", "Rohtak", "Sirsa", "Sonipat", "Yamunanagar"],
    "Himachal Pradesh": ["Bilaspur", "Chamba", "Hamirpur", "Kangra", "Kinnaur", "Kullu", "Lahaul & Spiti", "Mandi", "Shimla", "Sirmaur (Sirmour)", "Solan", "Una"],
    "Jammu and Kashmir": ["Anantnag", "Bandipore", "Baramulla", "Budgam", "Doda", "Ganderbal", "Jammu", "Kathua", "Kishtwar", "Kulgam", "Kupwara", "Poonch", "Pulwama", "Rajouri", "Ramban", "Reasi", "Samba", "Shopian", "Srinagar", "Udhampur"],
    "Jharkhand": ["Bokaro", "Chatra", "Deoghar", "Dhanbad", "Dumka", "East Singhbhum", "Garhwa", "Giridih", "Godda", "Gumla", "Hazaribag", "Jamtara", "Khunti", "Koderma", "Latehar", "Lohardaga", "Pakur", "Palamu", "Ramgarh", "Ranchi", "Sahibganj", "Seraikela-Kharsawan", "Simdega", "West Singhbhum"],
    "Karnataka": ["Bagalkot", "Ballari (Bellary)", "Belagavi (Belgaum)", "Bengaluru (Bangalore) Rural", "Bengaluru (Bangalore) Urban", "Bidar", "Chamarajanagar", "Chikballapur", "Chikkamagaluru (Chikmagalur)", "Chitradurga", "Dakshina Kannada", "Davangere", "Dharwad", "Gadag", "Hassan", "Haveri", "Kalaburagi (Gulbarga)", "Kodagu", "Kolar", "Koppal", "Mandya", "Mysuru (Mysore)", "Raichur", "Ramanagara", "Shivamogga (Shimoga)", "Tumakuru (Tumkur)", "Udupi", "Uttara Kannada (Karwar)", "Vijayapura (Bijapur)", "Yadgir"],
    "Kerala": ["Alappuzha", "Ernakulam", "Idukki", "Kannur", "Kasaragod", "Kollam", "Kottayam", "Kozhikode", "Malappuram", "Palakkad", "Pathanamthitta", "Thiruvananthapuram", "Thrissur", "Wayanad"],
    "Ladakh": ["Kargil", "Leh"],
    "Lakshadweep": ["Lakshadweep"],
    "Madhya Pradesh": ["Agar Malwa", "Alirajpur", "Anuppur", "Ashoknagar", "Balaghat", "Barwani", "Betul", "Bhind", "Bhopal", "Burhanpur", "Chhatarpur", "Chhindwara", "Damoh", "Datia", "Dewas", "Dhar", "Dindori", "Guna", "Gwalior", "Harda", "Hoshangabad", "Indore", "Jabalpur", "Jhabua", "Katni", "Khandwa", "Khargone", "Mandla", "Mandsaur", "Morena", "Narsinghpur", "Neemuch", "Panna", "Raisen", "Rajgarh", "Ratlam", "Rewa", "Sagar", "Satna", "Sehore", "Seoni", "Shahdol", "Shajapur", "Sheopur", "Shivpuri", "Sidhi", "Singrauli", "Tikamgarh", "Ujjain", "Umaria", "Vidisha"],
    "Maharashtra": ["Ahmednagar", "Akola", "Amravati", "Aurangabad", "Beed", "Bhandara", "Buldhana", "Chandrapur", "Dhule", "Gadchiroli", "Gondia", "Hingoli", "Jalgaon", "Jalna", "Kolhapur", "Latur", "Mumbai City", "Mumbai Suburban", "Nagpur", "Nanded", "Nandurbar", "Nashik", "Osmanabad", "Palghar", "Parbhani", "Pune", "Raigad", "Ratnagiri", "Sangli", "Satara", "Sindhudurg", "Solapur", "Thane", "Wardha", "Washim", "Yavatmal"],
    "Manipur": ["Bishnupur", "Chandel", "Churachandpur", "Imphal East", "Imphal West", "Jiribam", "Kakching", "Kamjong", "Kangpokpi", "Noney", "Pherzawl", "Senapati", "Tamenglong", "Tengnoupal", "Thoubal", "Ukhrul"],
    "Meghalaya": ["East Garo Hills", "East Jaintia Hills", "East Khasi Hills", "North Garo Hills", "Ri Bhoi", "South Garo Hills", "South West Garo Hills", "South West Khasi Hills", "West Garo Hills", "West Jaintia Hills", "West Khasi Hills"],
    "Mizoram": ["Aizawl", "Champhai", "Kolasib", "Lawngtlai", "Lunglei", "Mamit", "Saiha", "Serchhip"],
    "Nagaland": ["Dimapur", "Kiphire", "Kohima", "Longleng", "Mokokchung", "Mon", "Peren", "Phek", "Tuensang", "Wokha", "Zunheboto"],
    "Odisha": ["Angul", "Balangir", "Balasore", "Bargarh", "Bhadrak", "Boudh", "Cuttack", "Deogarh", "Dhenkanal", "Gajapati", "Ganjam", "Jagatsinghapur", "Jajpur", "Jharsuguda", "Kalahandi", "Kandhamal", "Kendrapara", "Kendujhar (Keonjhar)", "Khordha", "Koraput", "Malkangiri", "Mayurbhanj", "Nabarangpur", "Nayagarh", "Nuapada", "Puri", "Rayagada", "Sambalpur", "Sonepur", "Sundargarh"],
    "Puducherry": ["Karaikal", "Mahe", "Puducherry", "Yanam"],
    "Punjab": ["Amritsar", "Barnala", "Bathinda", "Faridkot", "Fatehgarh Sahib", "Fazilka", "Ferozepur", "Gurdaspur", "Hoshiarpur", "Jalandhar", "Kapurthala", "Ludhiana", "Mansa", "Moga", "Muktsar", "Nawanshahr (Shahid Bhagat Singh Nagar)", "Pathankot", "Patiala", "Rupnagar", "Sahibzada Ajit Singh Nagar (Mohali)", "Sangrur", "Tarn Taran"],
    "Rajasthan": ["Ajmer", "Alwar", "Banswara", "Baran", "Barmer", "Bharatpur", "Bhilwara", "Bikaner", "Bundi", "Chittorgarh", "Churu", "Dausa", "Dholpur", "Dungarpur", "Hanumangarh", "Jaipur", "Jaisalmer", "Jalore", "Jhalawar", "Jhunjhunu", "Jodhpur", "Karauli", "Kota", "Nagaur", "Pali", "Pratapgarh", "Rajsamand", "Sawai Madhopur", "Sikar", "Sirohi", "Sri Ganganagar", "Tonk", "Udaipur"],
    "Sikkim": ["East Sikkim", "North Sikkim", "South Sikkim", "West Sikkim"],
    "Tamil Nadu": ["Ariyalur", "Chennai", "Coimbatore", "Cuddalore", "Dharmapuri", "Dindigul", "Erode", "Kanchipuram", "Kanyakumari", "Karur", "Krishnagiri", "Madurai", "Nagapattinam", "Namakkal", "Nilgiris", "Perambalur", "Pudukkottai", "Ramanathapuram", "Salem", "Sivaganga", "Thanjavur", "Theni", "Thoothukudi (Tuticorin)", "Tiruchirappalli", "Tirunelveli", "Tiruppur", "Tiruvallur", "Tiruvannamalai", "Tiruvarur", "Vellore", "Viluppuram", "Virudhunagar"],
    "Telangana": ["Adilabad", "Bhadradri Kothagudem", "Hyderabad", "Jagtial", "Jangaon", "Jayashankar Bhoopalpally", "Jogulamba Gadwal", "Kamareddy", "Karimnagar", "Khammam", "Komaram Bheem Asifabad", "Mahabubabad", "Mahabubnagar", "Mancherial", "Medak", "Medchal", "Nagarkurnool", "Nalgonda", "Nirmal", "Nizamabad", "Peddapalli", "Rajanna Sircilla", "Rangareddy", "Sangareddy", "Siddipet", "Suryapet", "Vikarabad", "Wanaparthy", "Warangal (Rural)", "Warangal (Urban)", "Yadadri Bhuvanagiri"],
    "Tripura": ["Dhalai", "Gomati", "Khowai", "North Tripura", "Sepahijala", "South Tripura", "Unakoti", "West Tripura"],
    "Uttar Pradesh": ["Agra", "Aligarh", "Allahabad", "Ambedkar Nagar", "Amethi (Chatrapati Sahuji Mahraj Nagar)", "Amroha (J.P. Nagar)", "Auraiya", "Azamgarh", "Baghpat", "Bahraich", "Ballia", "Balrampur", "Banda", "Barabanki", "Bareilly", "Basti", "Bhadohi", "Bijnor", "Budaun", "Bulandshahr", "Chandauli", "Chitrakoot", "Deoria", "Etah", "Etawah", "Faizabad", "Farrukhabad", "Fatehpur", "Firozabad", "Gautam Buddha Nagar", "Ghaziabad", "Ghazipur", "Gonda", "Gorakhpur", "Hamirpur", "Hapur (Panchsheel Nagar)", "Hardoi", "Hathras", "Jalaun", "Jaunpur", "Jhansi", "Kannauj", "Kanpur Dehat", "Kanpur Nagar", "Kanshiram Nagar (Kasganj)", "Kaushambi", "Kushinagar (Padrauna)", "Lakhimpur - Kheri", "Lalitpur", "Lucknow", "Maharajganj", "Mahoba", "Mainpuri", "Mathura", "Mau", "Meerut", "Mirzapur", "Moradabad", "Muzaffarnagar", "Pilibhit", "Pratapgarh", "RaeBareli", "Rampur", "Saharanpur", "Sambhal (Bhim Nagar)", "Sant Kabir Nagar", "Shahjahanpur", "Shamali (Prabuddh Nagar)", "Shravasti", "Siddharth Nagar", "Sitapur", "Sonbhadra", "Sultanpur", "Unnao", "Varanasi"],
    "Uttarakhand": ["Almora", "Bageshwar", "Chamoli", "Champawat", "Dehradun", "Haridwar", "Nainital", "Pauri Garhwal", "Pithoragarh", "Rudraprayag", "Tehri Garhwal", "Udham Singh Nagar", "Uttarkashi"],
    "West Bengal": ["Alipurduar", "Bankura", "Birbhum", "Burdwan (Bardhaman)", "Cooch Behar", "Dakshin Dinajpur (South Dinajpur)", "Darjeeling", "Hooghly", "Howrah", "Jalpaiguri", "Kalimpong", "Kolkata", "Malda", "Murshidabad", "Nadia", "North 24 Parganas", "Paschim Medinipur (West Medinipur)", "Purba Medinipur (East Medinipur)", "Purulia", "South 24 Parganas", "Uttar Dinajpur (North Dinajpur)"]
};

document.addEventListener('DOMContentLoaded', function () {
    var stateSelects = document.querySelectorAll('select[name="state"]');
    var districtInput = document.getElementById('cityInput');

    if (stateSelects.length === 0 || !districtInput) {
        return;
    }

    var wasRequired = !!districtInput.required;
    var originalName = districtInput.name || 'city';
    var originalValue = (districtInput.value || '').trim();
    var originalPlaceholder = districtInput.getAttribute('placeholder') || 'Type district / city…';

    // Map common legacy spellings to canonical state names
    var STATE_ALIASES = {
        'jammu & kashmir': 'Jammu and Kashmir',
        'orissa': 'Odisha',
        'pondicherry': 'Puducherry',
        'uttaranchal': 'Uttarakhand',
        'andaman & nicobar': 'Andaman and Nicobar Islands',
        'andaman & nicobar islands': 'Andaman and Nicobar Islands',
        'dadra & nagar haveli': 'Dadra and Nagar Haveli and Daman and Diu',
        'daman & diu': 'Dadra and Nagar Haveli and Daman and Diu',
        'nct of delhi': 'Delhi',
        'national capital territory of delhi': 'Delhi',
        'new delhi': 'Delhi',
        'daman and diu': 'Dadra and Nagar Haveli and Daman and Diu',
        'dadra and nagar haveli': 'Dadra and Nagar Haveli and Daman and Diu',
        'telengana': 'Telangana'
    };

    var DISTRICT_ALIASES = {
        'trivandrum': 'Thiruvananthapuram',
        'calicut': 'Kozhikode',
        'trichur': 'Thrissur',
        'quilon': 'Kollam',
        'alleppey': 'Alappuzha',
        'palghat': 'Palakkad',
        'cannanore': 'Kannur',
        'kochi': 'Ernakulam',
        'cochin': 'Ernakulam',
        'ernakulam district': 'Ernakulam',
        'bangalore': 'Bengaluru (Bangalore) Urban',
        'bangalore urban': 'Bengaluru (Bangalore) Urban',
        'bengaluru urban': 'Bengaluru (Bangalore) Urban',
        'bengaluru': 'Bengaluru (Bangalore) Urban',
        'bangalore rural': 'Bengaluru (Bangalore) Rural',
        'bengaluru rural': 'Bengaluru (Bangalore) Rural',
        'mysore': 'Mysuru (Mysore)',
        'mysuru': 'Mysuru (Mysore)',
        'belgaum': 'Belagavi (Belgaum)',
        'belagavi': 'Belagavi (Belgaum)',
        'bellary': 'Ballari (Bellary)',
        'ballari': 'Ballari (Bellary)',
        'bijapur': 'Vijayapura (Bijapur)',
        'vijayapura': 'Vijayapura (Bijapur)',
        'gulbarga': 'Kalaburagi (Gulbarga)',
        'kalaburagi': 'Kalaburagi (Gulbarga)',
        'hubli': 'Dharwad',
        'hubballi': 'Dharwad',
        'hubli-dharwad': 'Dharwad',
        'mangalore': 'Dakshina Kannada',
        'mangaluru': 'Dakshina Kannada',
        'shivamogga': 'Shivamogga (Shimoga)',
        'shimoga': 'Shivamogga (Shimoga)',
        'tumkur': 'Tumakuru (Tumkur)',
        'tumakuru': 'Tumakuru (Tumkur)',
        'chikmagalur': 'Chikkamagaluru (Chikmagalur)',
        'chikkamagaluru': 'Chikkamagaluru (Chikmagalur)',
        'gurgaon': 'Gurugram (Gurgaon)',
        'gurugram': 'Gurugram (Gurgaon)',
        'mewat': 'Nuh',
        'pondicherry': 'Puducherry',
        'madras': 'Chennai',
        'greater chennai': 'Chennai',
        'bombay': 'Mumbai City',
        'mumbai': 'Mumbai Suburban',
        'mumbai city': 'Mumbai City',
        'mumbai suburban': 'Mumbai Suburban',
        'calcutta': 'Kolkata',
        'baroda': 'Vadodara',
        'poona': 'Pune',
        'benares': 'Varanasi',
        'banaras': 'Varanasi',
        'prayagraj': 'Allahabad',
        'ayodhya': 'Faizabad',
        'gauhati': 'Kamrup Metropolitan',
        'guwahati': 'Kamrup Metropolitan',
        'trichy': 'Tiruchirappalli',
        'tiruchirapalli': 'Tiruchirappalli',
        'tuticorin': 'Thoothukudi (Tuticorin)',
        'thoothukudi': 'Thoothukudi (Tuticorin)',
        'noida': 'Gautam Buddha Nagar',
        'greater noida': 'Gautam Buddha Nagar',
        'mohali': 'Sahibzada Ajit Singh Nagar (Mohali)',
        'warangal': 'Warangal (Urban)',
        'secunderabad': 'Hyderabad'
    };

    function cleanAdminText(s) {
        return String(s || '')
            .replace(/\s+(district|dist\.?|taluk|taluka|tehsil|mandal|sub-?division|division)$/i, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function findCanonicalState(val) {
        if (!val) return '';
        var low = val.trim().toLowerCase();
        if (STATE_ALIASES[low]) return STATE_ALIASES[low];
        var keys = Object.keys(IN_CITIES);
        for (var i = 0; i < keys.length; i++) {
            if (keys[i].toLowerCase() === low) return keys[i];
        }
        var ampNorm = low.replace(/\s*&\s*/g, ' and ');
        for (var j = 0; j < keys.length; j++) {
            if (keys[j].toLowerCase() === ampNorm) return keys[j];
        }
        return val.trim();
    }

    function normalizeText(s) {
        return String(s || '').toLowerCase().replace(/\s*\([^)]*\)\s*/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function matchesDistrict(optionVal, targetVal) {
        if (!optionVal || !targetVal) return false;
        var a = optionVal.trim().toLowerCase();
        var cleaned = cleanAdminText(targetVal);
        var b = cleaned.toLowerCase();
        var aliased = DISTRICT_ALIASES[b] ? DISTRICT_ALIASES[b].toLowerCase() : '';
        if (aliased) return a === aliased;
        if (a === b) return true;
        if (normalizeText(a) === normalizeText(b)) return true;
        if (a.indexOf('(' + b + ')') !== -1) return true;
        return false;
    }

    // Build wrapper so user can always switch to typing a custom district if needed
    var parent = districtInput.parentNode;
    var districtSelect = document.createElement('select');
    districtSelect.name = originalName;
    districtSelect.id = 'cityInput';
    districtSelect.className = 'form-select bi-form-input';
    districtSelect.required = wasRequired;

    var customInput = document.createElement('input');
    customInput.type = 'text';
    customInput.className = 'form-control bi-form-input d-none';
    customInput.placeholder = originalPlaceholder;
    customInput.name = '';
    customInput.required = false;

    var backToListBtn = document.createElement('button');
    backToListBtn.type = 'button';
    backToListBtn.className = 'btn btn-outline-secondary bi-input-group-mid-btn d-none';
    backToListBtn.title = 'Back to district list';
    backToListBtn.innerHTML = '<i class="bi bi-list"></i>';

    parent.replaceChild(districtSelect, districtInput);
    districtSelect.insertAdjacentElement('afterend', customInput);
    customInput.insertAdjacentElement('afterend', backToListBtn);

    var CUSTOM_VALUE = '__bi_custom__';

    function showCustomInput(initialText) {
        districtSelect.name = '';
        districtSelect.required = false;
        districtSelect.classList.add('d-none');

        customInput.name = originalName;
        customInput.required = wasRequired;
        customInput.value = initialText || '';
        customInput.classList.remove('d-none');
        backToListBtn.classList.remove('d-none');
        customInput.id = 'cityInput';
        districtSelect.id = 'citySelect';
        customInput.focus();
    }

    function showSelectMode() {
        customInput.name = '';
        customInput.required = false;
        customInput.classList.add('d-none');
        backToListBtn.classList.add('d-none');
        customInput.id = 'cityCustomInput';

        districtSelect.name = originalName;
        districtSelect.required = wasRequired;
        districtSelect.classList.remove('d-none');
        districtSelect.id = 'cityInput';
    }

    backToListBtn.addEventListener('click', function () {
        var curState = stateSelects[0] ? stateSelects[0].value : '';
        updateDistricts(curState, '');
    });

    // Keep select available via a tiny reset helper if user clears custom input
    function updateDistricts(selectedState, preselectedValue) {
        showSelectMode();
        var canonicalState = findCanonicalState(selectedState);
        var target = (preselectedValue !== undefined && preselectedValue !== null)
            ? String(preselectedValue).trim()
            : '';

        districtSelect.innerHTML = '<option value="">Select District…</option>';
        var matched = false;

        if (canonicalState && IN_CITIES[canonicalState]) {
            var districts = IN_CITIES[canonicalState];
            districts.forEach(function (district) {
                var option = document.createElement('option');
                option.value = district;
                option.text = district;
                if (target && !matched && matchesDistrict(district, target)) {
                    option.selected = true;
                    matched = true;
                }
                districtSelect.appendChild(option);
            });
        }

        // Preserve any existing/saved district or GPS-detected district even if not in static list
        if (target && !matched) {
            var savedOpt = document.createElement('option');
            savedOpt.value = target;
            savedOpt.text = target;
            savedOpt.selected = true;
            districtSelect.appendChild(savedOpt);
            matched = true;
        }

        // Always allow typing a custom district / city
        var otherOpt = document.createElement('option');
        otherOpt.value = CUSTOM_VALUE;
        otherOpt.text = 'Other (type manually)…';
        districtSelect.appendChild(otherOpt);
    }

    districtSelect.addEventListener('change', function () {
        if (this.value === CUSTOM_VALUE) {
            showCustomInput('');
        }
    });

    // Normalize initial state select value if a legacy alias was saved
    var activeState = '';
    stateSelects.forEach(function (sel) {
        if (sel.value) {
            var canon = findCanonicalState(sel.value);
            if (canon !== sel.value) {
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value.toLowerCase() === canon.toLowerCase()) {
                        sel.value = sel.options[i].value;
                        break;
                    }
                }
            }
            activeState = sel.value;
        }
    });

    updateDistricts(activeState, originalValue);

    // Update districts when state changes — preserve value only if valid for new state or explicitly passed
    stateSelects.forEach(function (stateSelect) {
        stateSelect.addEventListener('change', function (e) {
            var currentVal = (districtSelect.value === CUSTOM_VALUE ? customInput.value : (customInput.name === originalName ? customInput.value : districtSelect.value)).trim();
            // If triggered programmatically with detail.preserveDistrict, pass it through
            var preserve = (e && e.detail && e.detail.preserveDistrict) ? e.detail.preserveDistrict : '';
            var keepVal = preserve || (matchesDistrictInState(this.value, currentVal) ? currentVal : '');
            updateDistricts(this.value, keepVal);

            // Keep any duplicate state selects in sync
            stateSelects.forEach(function (s) {
                if (s !== stateSelect) s.value = stateSelect.value;
            });
        });
    });

    function matchesDistrictInState(stateVal, districtVal) {
        if (!stateVal || !districtVal) return false;
        var canon = findCanonicalState(stateVal);
        var list = IN_CITIES[canon];
        if (!list) return false;
        for (var i = 0; i < list.length; i++) {
            if (matchesDistrict(list[i], districtVal)) return true;
        }
        return false;
    }

    // Expose helper so listing_form.js GPS Detect / Google Maps sync can reliably apply detected state + district
    window.biSetStateAndDistrict = function (stateName, districtName, localityName) {
        var canonState = findCanonicalState(stateName);
        var matchedState = '';
        if (canonState && stateSelects.length > 0) {
            var primary = stateSelects[0];
            for (var i = 0; i < primary.options.length; i++) {
                if (primary.options[i].value.toLowerCase() === canonState.toLowerCase()) {
                    primary.value = primary.options[i].value;
                    matchedState = primary.value;
                    break;
                }
            }
            if (matchedState) {
                stateSelects.forEach(function (s) { s.value = matchedState; });
            }
        }
        var targetState = matchedState || (stateSelects[0] ? stateSelects[0].value : '');
        var chosenDist = cleanAdminText(districtName || '');
        if ((!chosenDist || (targetState && !matchesDistrictInState(targetState, chosenDist))) && localityName) {
            var cleanLoc = cleanAdminText(localityName);
            if (!targetState || matchesDistrictInState(targetState, cleanLoc) || !chosenDist) {
                chosenDist = cleanLoc;
            }
        }
        updateDistricts(targetState, chosenDist);
        var finalDist = (districtSelect.value && districtSelect.value !== CUSTOM_VALUE) ? districtSelect.value : chosenDist;
        return { state: matchedState, district: finalDist || '' };
    };
});
