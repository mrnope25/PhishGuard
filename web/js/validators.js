/* Browser-side copies of the server rules (php/validation.php). The server is always the authority. */
(function (w) {
  'use strict';
  const COMMON = ['password', 'password1', 'password123', '12345678', '123456789', 'qwerty123', 'qwertyuiop', 'iloveyou1', 'admin123', 'letmein123', 'welcome123', 'abc12345', '11111111'];
  const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];

  function titleCase(v, lowerFirstMsg, innerMsg) {
    for (const word of v.split(' ')) {
      if (!word) continue;
      const first = Array.from(word)[0];
      if (first.toUpperCase() !== first) return lowerFirstMsg;
      const rest = Array.from(word).slice(1).join('');
      if (rest && rest.toLowerCase() !== rest) return innerMsg;
    }
    return null;
  }

  const V = {
    name(v, label, required) {
      if (required === undefined) required = true;
      if (v === '') return required ? label + ' is required.' : null;
      if (/\s{2,}/u.test(v)) return 'Double space is not allowed.';
      if (/\d/u.test(v)) return 'Numbers are not allowed in ' + label + '.';
      if (/[^\p{L} ]/u.test(v)) return 'Special characters are not allowed in ' + label + '.';
      const len = Array.from(v).length;
      if (len < 2) return label + ' must be at least 2 characters.';
      if (len > 50) return label + ' must not exceed 50 characters.';
      if (v.toUpperCase() === v) return 'Do not use all capital letters.';
      if (/(\p{L})\1\1/iu.test(v)) return 'Three consecutive identical letters are not allowed.';
      return titleCase(v, 'First letter of your name must be capital.', 'Only the first letter of each word may be capital (example: Juan Carlo).');
    },
    idNumber(v) {
      if (v === '') return 'ID Number is required.';
      return /^\d{4}-\d{4}$/.test(v) ? null : 'ID Number must follow the format xxxx-xxxx.';
    },
    street(v) {
      if (v === '') return 'Purok/Street is required.';
      if (/\s{2,}/.test(v)) return 'Double space is not allowed.';
      if (!/^[A-Za-z0-9 ]+$/.test(v)) return 'Purok/Street may contain letters, digits and spaces only.';
      if (v.length < 3) return 'Purok/Street must be at least 3 characters.';
      if (v.length > 50) return 'Purok/Street must not exceed 50 characters.';
      return null;
    },
    place(v, label) {
      if (v === '') return label + ' is required.';
      if (/\s{2,}/.test(v)) return 'Double space is not allowed.';
      if (!/^[A-Za-z ]+$/.test(v)) return label + ' may contain letters and spaces only.';
      if (v.length < 2) return label + ' must be at least 2 characters.';
      if (v.length > 50) return label + ' must not exceed 50 characters.';
      const m = 'Each word in ' + label + ' must start with a capital letter and the rest lowercase (example: San Jose).';
      return titleCase(v, m, m);
    },
    zip(v) {
      if (v === '') return 'ZIP Code is required.';
      return /^\d{4}$/.test(v) ? null : 'ZIP Code must be exactly 4 digits.';
    },
    email(v) {
      if (v === '') return 'Email is required.';
      if (v.length > 100) return 'Email must not exceed 100 characters.';
      if (/\s/.test(v) || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Please enter a valid email address.';
      return null;
    },
    username(v) {
      if (v === '') return 'Username is required.';
      if (!/^[A-Za-z]/.test(v)) return 'Username must start with a letter.';
      if (!/^[A-Za-z0-9]+$/.test(v)) return 'Username may contain letters and digits only.';
      if (v.length < 6) return 'Username must be at least 6 characters.';
      if (v.length > 18) return 'Username must not exceed 18 characters.';
      return null;
    },
    strength(p, username) {
      const len = Array.from(p).length;
      const classes = (/[a-z]/.test(p) ? 1 : 0) + (/[A-Z]/.test(p) ? 1 : 0) + (/\d/.test(p) ? 1 : 0) + (/[^A-Za-z0-9]/.test(p) ? 1 : 0);
      if (len < 10 || classes < 3) return 'weak';
      if (COMMON.indexOf(p.toLowerCase()) !== -1) return 'weak';
      if (username && username.length >= 4 && p.toLowerCase().indexOf(username.toLowerCase()) !== -1) return 'weak';
      if (len >= 12 && classes === 4) return 'strong';
      return 'medium';
    },
    password(p, username) {
      if (p === '') return 'Password is required.';
      const len = Array.from(p).length;
      if (len < 10) return 'Password must be at least 10 characters.';
      if (len > 64) return 'Password must not exceed 64 characters.';
      if (V.strength(p, username) === 'weak') return 'Password is too weak. Use 10+ characters with at least 3 of: lowercase, uppercase, numbers, symbols.';
      return null;
    },
    /** @returns {{err:string|null, age:number|null}} */
    birthdate(v) {
      if (v === '') return { err: 'Birthdate is required.', age: null };
      const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v);
      if (!m) return { err: 'Please enter a valid birthdate.', age: null };
      const y = +m[1], mo = +m[2], d = +m[3];
      const dt = new Date(y, mo - 1, d);
      if (dt.getFullYear() !== y || dt.getMonth() !== mo - 1 || dt.getDate() !== d) return { err: 'Please enter a valid birthdate.', age: null };
      const today = new Date(); today.setHours(0, 0, 0, 0);
      if (dt > today) return { err: 'Birthdate cannot be in the future.', age: null };
      let age = today.getFullYear() - y;
      if (today.getMonth() < mo - 1 || (today.getMonth() === mo - 1 && today.getDate() < d)) age--;
      if (age > 120) return { err: 'Please enter a valid birthdate.', age: null };
      if (age < 18) return { err: 'You must be at least 18 years old to register.', age: age };
      return { err: null, age: age };
    },
    phone(v) {
      if (v === '') return 'Mobile Number is required.';
      return /^09\d{2}-\d{3}-\d{4}$/.test(v) ? null : 'Mobile Number must follow the format 09xx-xxx-xxxx.';
    },
    purpose(v) {
      if (v === '') return 'Please tell us how you plan to use PhishGuard.';
      if (v.length < 10) return 'Please write at least 10 characters.';
      if (v.length > 200) return 'Please keep it within 200 characters.';
      if (!/^[A-Za-z0-9 .,'!?-]+$/.test(v)) return "Only letters, digits, spaces and . , ' ! ? - are allowed.";
      if (/\s{2,}/.test(v)) return 'Double space is not allowed.';
      return null;
    },
    answer(v) {
      if (v === '') return 'Answer is required.';
      if (/\s{2,}/.test(v)) return 'Double space is not allowed.';
      if (!/^[A-Za-z ]+$/.test(v)) return 'Answer may contain letters and spaces only.';
      if (v.length < 2) return 'Answer must be at least 2 characters.';
      if (v.length > 50) return 'Answer must not exceed 50 characters.';
      return null;
    },
    nameExt(choice, other) {
      if (choice === '' || choice === 'Jr.' || choice === 'Sr.') return { field: 'name_ext', err: null };
      if (other === '') return { field: 'name_ext_other', err: 'Please type the Name Extension (I, II, III, IV, IX or X).' };
      if (ROMAN.indexOf(other) === -1) return { field: 'name_ext_other', err: 'Name Extension must be a Roman numeral such as I, II, III, IV, IX or X.' };
      return { field: 'name_ext_other', err: null };
    }
  };
  w.PGV = V;
})(window);
