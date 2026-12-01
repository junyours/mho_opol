/**
 * Bilingual strings for the mobile app.
 *
 * Keys stay in English so the source reads the same regardless of the active
 * language; only the values change. "bisaya" is the Cebuano-English mix the
 * clinic speaks day to day and is the default, with "en" as the pure-English
 * fallback.
 *
 * House style for the Bisaya column: keep it short. Everyday words go Cebuano
 * ("Sulod", "Ngalan"), while clinical or long-form wording stays English so the
 * screens never grow a wall of text.
 */
export type Language = "bisaya" | "en";

export const DEFAULT_LANGUAGE: Language = "bisaya";

export const LANGUAGE_OPTIONS: { value: Language; label: string }[] = [
  { value: "bisaya", label: "Cebuano" },
  { value: "en", label: "English" },
];

type Entry = { bisaya: string; en: string };

export const translations = {
  // ---------------------------------------------------------------- shared
  "common.logout": { bisaya: "Log out", en: "Log out" },
  "common.loggingOut": { bisaya: "Ga-log out...", en: "Logging out..." },
  "common.signOut": { bisaya: "Sign out", en: "Sign out" },
  "common.signingOut": { bisaya: "Ga-sign out...", en: "Signing out..." },
  "common.networkError": {
    bisaya:
      "Dili maka-connect. Palihog susiha ang imong internet ug sulayi pag-usab.",
    en: "Can't connect. Please check your internet and try again.",
  },
  "common.offline": {
    bisaya: "Walay internet. Palihog susiha ang imong koneksyon.",
    en: "No internet connection. Please check your connectivity.",
  },
  "common.pleaseFillAll": {
    bisaya: "Fill-upi tanan nga field.",
    en: "Please fill in all fields.",
  },
  "common.passwordsDoNotMatch": {
    bisaya: "Wala nag-match ang password.",
    en: "Passwords do not match.",
  },
  "common.saving": { bisaya: "Ga-save...", en: "Saving..." },
  "common.saved": { bisaya: "Na-save na.", en: "Saved." },
  "common.email": { bisaya: "Email", en: "Email" },
  "common.yourEmail": { bisaya: "imong email", en: "your email" },
  "common.password": { bisaya: "Password", en: "Password" },
  "common.confirmPassword": {
    bisaya: "Kumpirma Password",
    en: "Confirm Password",
  },
  "common.newPassword": {
    bisaya: "Bag-ong password",
    en: "New password",
  },
  "common.confirmNewPassword": {
    bisaya: "Kumpirma ang bag-ong password",
    en: "Confirm new password",
  },
  "common.savePassword": {
    bisaya: "I-save ang Password",
    en: "Save Password",
  },
  "common.firstName": { bisaya: "Unang ngalan", en: "First name" },
  "common.lastName": { bisaya: "Apelyido", en: "Last name" },
  "common.language": { bisaya: "Pinulongan", en: "Language" },
  "common.close": { bisaya: "Sirado", en: "Close" },
  "common.next": { bisaya: "Sunod", en: "Next" },
  "common.back": { bisaya: "Balik", en: "Back" },
  "common.loading": { bisaya: "Ga-load…", en: "Loading…" },
  "common.loginAgain": {
    bisaya: "Palihog log in og usab.",
    en: "Please log in again.",
  },
  "common.delete": { bisaya: "Tangtang", en: "Delete" },
  "common.cancel": { bisaya: "Cancel", en: "Cancel" },
  "common.done": { bisaya: "Done", en: "Done" },
  // One line describing a waived discount: type, rate and the peso amount.
  "common.discountLine": {
    bisaya: "{type} Discount {percent}% · {amount} ang nabawas",
    en: "{type} Discount {percent}% · {amount} discounted",
  },
  "common.passwordMin": {
    bisaya: "Ang password kinahanglan 8+ characters.",
    en: "Password must be at least 8 characters.",
  },

  // --------------------------------------------------------------- login
  "login.resetTitle": {
    bisaya: "Reset imong\npassword",
    en: "Reset your\npassword",
  },
  "login.resetStep1Sub": {
    bisaya: "Ibutang imong email para makadawat og 5-digit passcode",
    en: "Enter your email to receive a 5-digit passcode",
  },
  "login.resetStep2Sub": {
    bisaya: "Ibutang ang passcode para magpadayon",
    en: "Enter the mock passcode to continue",
  },
  "login.resetStep3Sub": {
    bisaya: "Himo ug kumpirma imong bag-ong password",
    en: "Create and confirm your new password",
  },
  "login.emailPlaceholder": {
    bisaya: "Ibutang imong email",
    en: "Enter your email",
  },
  "login.passwordPlaceholder": {
    bisaya: "Ibutang imong password",
    en: "Enter your password",
  },
  "login.forgotPassword": {
    bisaya: "Nakalimot sa Password?",
    en: "Forgot Password?",
  },
  "login.stepOf": { bisaya: "Step {step} sa 3", en: "Step {step} of 3" },
  "login.passcodePlaceholder": {
    bisaya: "Ibutang ang 5-digit passcode",
    en: "Enter 5-digit passcode",
  },
  "login.sendPasscode": { bisaya: "Padala Passcode", en: "Send Passcode" },
  "login.sendingPasscode": {
    bisaya: "Ga-padala passcode...",
    en: "Sending passcode...",
  },
  "login.verifyPasscode": { bisaya: "Verify Passcode", en: "Verify Passcode" },
  "login.verifying": { bisaya: "Ga-verify...", en: "Verifying..." },
  "login.updatePassword": {
    bisaya: "I-update Password",
    en: "Update Password",
  },
  "login.updatingPassword": {
    bisaya: "Ga-update password...",
    en: "Updating password...",
  },
  "login.noAccount": {
    bisaya: "Wala pa kay account?",
    en: "Don't have an account yet?",
  },
  "login.register": { bisaya: "Register", en: "Register" },
  "login.backToLogin": { bisaya: "Balik sa Login", en: "Back to Login" },
  "login.err.enterEmailPassword": {
    bisaya: "Ibutang imong email ug password.",
    en: "Please enter your email and password.",
  },
  "login.err.unableToSignIn": {
    bisaya: "Dili maka-sign in.",
    en: "Unable to sign in.",
  },
  "login.notice.passcodeSent": {
    bisaya: "Na-send ang 5-digit passcode sa {email}.",
    en: "A 5-digit passcode was sent to {email}.",
  },
  "login.notice.passcodeAccepted": {
    bisaya: "OK ang passcode. Pwede na mag-set og bag-ong password.",
    en: "Passcode accepted. You can now set a new password.",
  },
  "login.err.enterConfirmNewPassword": {
    bisaya: "Ibutang ug kumpirma imong bag-ong password.",
    en: "Please enter and confirm your new password.",
  },
  "login.notice.canLoginNow": {
    bisaya: "Pwede na ka mag-login gamit ang bag-ong password.",
    en: "You can now log in with the new password.",
  },
  "login.err.enterEmail": {
    bisaya: "Ibutang imong email.",
    en: "Please enter your email.",
  },
  "login.err.invalidCode": {
    bisaya: "Sayop o na-expire ang passcode.",
    en: "Invalid or expired passcode.",
  },
  "login.err.tooManyRequests": {
    bisaya: "Sobra na ka daghan ang attempts. Sulayi pag-usab unya.",
    en: "Too many attempts. Please try again later.",
  },

  // -------------------------------------------------------- create account
  "create.haveAccount": {
    bisaya: "Naa nay account?",
    en: "Already have an account?",
  },
  "create.logIn": { bisaya: "Log in", en: "Log in" },
  "create.err.invalidEmail": {
    bisaya: "Ibutang ang tarong nga email.",
    en: "Please enter a valid email address.",
  },
  "create.err.passwordStrong": {
    bisaya:
      "Ang password kinahanglan naay uppercase, lowercase, number, ug symbol.",
    en: "Password must include uppercase, lowercase, a number, and a symbol.",
  },
  "create.err.unableCreate": {
    bisaya: "Dili makahimo og account.",
    en: "Unable to create account.",
  },
  "create.err.autoLoginFailed": {
    bisaya:
      "Nahimo ang account pero wala ka-auto login. Palihog login manually.",
    en: "Account created but auto-login failed. Please login manually.",
  },
  "create.notice.created": {
    bisaya: "Successful ang paghimo sa account.",
    en: "Account created successfully.",
  },

  // ------------------------------------------------------------ first login
  "firstlogin.tagline": { bisaya: "PATIENT PORTAL", en: "PATIENT PORTAL" },
  "firstlogin.title": {
    bisaya: "Unang login\nseguridad setup",
    en: "First login\nsecurity setup",
  },
  "firstlogin.subtitle": {
    bisaya: "Ilisan imong temporary password para magpadayon",
    en: "Change your temporary password to continue",
  },
  "firstlogin.ruleLength": {
    bisaya: "8+ characters",
    en: "At least 8 characters",
  },
  "firstlogin.ruleUpper": {
    bisaya: "Usa ka uppercase",
    en: "One uppercase letter",
  },
  "firstlogin.ruleLower": {
    bisaya: "Usa ka lowercase",
    en: "One lowercase letter",
  },
  "firstlogin.ruleNumber": { bisaya: "Usa ka number", en: "One number" },
  "firstlogin.ruleSymbol": {
    bisaya: "Usa ka symbol (sama sa ! @ # $)",
    en: "One symbol (for example ! @ # $)",
  },
  "firstlogin.checklistTitle": {
    bisaya: "Kinahanglan naay",
    en: "Password must contain",
  },
  "firstlogin.newPasswordPlaceholder": {
    bisaya: "Ibutang imong bag-ong password",
    en: "Enter your new password",
  },
  "firstlogin.confirmPlaceholder": {
    bisaya: "Ibalik ibutang imong bag-ong password",
    en: "Re-enter your new password",
  },
  "firstlogin.footerNote": {
    bisaya: "Kung wala kay temporary password, kontaka ang front desk.",
    en: "If you did not receive a temporary password, contact the clinic front desk.",
  },
  "firstlogin.err.passwordPolicy": {
    bisaya:
      "Ang password kinahanglan 8+ characters ug naay uppercase, lowercase, number, ug symbol.",
    en: "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number, and a symbol.",
  },
  "firstlogin.err.unableUpdate": {
    bisaya: "Dili ma-update ang password. Sulayi og usab.",
    en: "Unable to update password. Please try again.",
  },

  // ------------------------------------------------------- pending approval
  "pending.title": {
    bisaya: "Nagpaabot sa approval",
    en: "Waiting for approval",
  },
  "pending.subtitle": {
    bisaya:
      "Na-submit na imong account setup. Palihog hulat sa admin/receptionist nga mo-review ug mo-approve.",
    en: "Your account setup was submitted. Please wait for the admin/receptionist to review and approve your account.",
  },
  "pending.statusLabel": { bisaya: "Status", en: "Status" },
  "pending.checking": { bisaya: "Ga-check…", en: "Checking…" },
  "pending.pendingLabel": {
    bisaya: "Pending approval",
    en: "Pending approval",
  },
  "pending.refresh": {
    bisaya: "I-refresh ang status",
    en: "Refresh status",
  },
  "pending.err.unableCheck": {
    bisaya: "Dili ma-check ang approval status.",
    en: "Unable to check approval status.",
  },

  // ------------------------------------------------ staff account only
  "staff.title": {
    bisaya: "Mobile access\ngi-restrict",
    en: "Mobile access\nrestricted",
  },
  "staff.subtitle": {
    bisaya: "Ang staff accounts kay sa website ra ma-access.",
    en: "Staff accounts are only accessible through website.",
  },
  "staff.message": {
    bisaya:
      "Ang staff accounts kay sa website ra ma-access, palihog login didto.",
    en: "Staff accounts are only accessible through website, please try login you account there",
  },

  // ----------------------------------------------------------- fillup info
  "fillup.title": {
    bisaya: "Ibutang imong detalye",
    en: "Tell us about yourself",
  },
  "fillup.subtitle": {
    bisaya: "Step 1 sa 3 · Kinahanglan ang personal info sa first login.",
    en: "Step 1 of 3 · Personal information is required on first login.",
  },
  "fillup.middleName": { bisaya: "Tunga nga ngalan", en: "Middle name" },
  "fillup.middleNameOptional": {
    bisaya: "Tunga nga ngalan (optional)",
    en: "Middle name (optional)",
  },
  "fillup.birthdate": {
    bisaya: "Petsa sa pagkatawo",
    en: "Date of birth",
  },
  "fillup.sex": { bisaya: "Sex", en: "Sex" },
  "fillup.selectSex": { bisaya: "Pili sa sex", en: "Select sex" },
  "fillup.sex.male": { bisaya: "Lalaki", en: "Male" },
  "fillup.sex.female": { bisaya: "Babaye", en: "Female" },
  "fillup.address": { bisaya: "Address", en: "Address" },
  "fillup.addressPlaceholder": {
    bisaya: "Kompleto nga address",
    en: "Full address",
  },
  "fillup.contactNumber": {
    bisaya: "Contact number",
    en: "Contact number",
  },
  "fillup.barangay": { bisaya: "Barangay", en: "Barangay" },
  "fillup.selectBarangay": {
    bisaya: "Pili ug barangay",
    en: "Select barangay",
  },
  "fillup.err.barangayRequired": {
    bisaya: "Kinahanglan ang barangay.",
    en: "Barangay is required.",
  },
  "fillup.err.barangayLoad": {
    bisaya: "Wala ma-load ang mga barangay.",
    en: "Failed to load barangays.",
  },
  "fillup.err.fromOpolRequired": {
    bisaya: "Pilia una kon taga-Opol ba ang pasyente.",
    en: "Select whether the patient is from Opol first.",
  },
  "fillup.err.noBarangayForResidency": {
    bisaya: "Walay barangay nga mubo sa pinili nga residency.",
    en: "No barangay available for the selected residency.",
  },
  "fillup.fromOpolHint": {
    bisaya:
      "Pilia una ang Oo o Dili — kini magdesisyon sa mga barangay nga mapili.",
    en: "Choose Yes or No first - this decides which barangays are available.",
  },
  "fillup.barangayHint": {
    bisaya: "Ang residente sa Opol kinahanglan mopili ug opisyal nga barangay.",
    en: "Opol residents must pick an official barangay.",
  },
  "fillup.selectFromOpolFirst": {
    bisaya: "Pilia una ang Oo o Dili",
    en: "Select From Opol first",
  },
  "fillup.notice": {
    bisaya: "Siguroa nga mo-match sa imong ID/document ang ibutang nimo.",
    en: "Make sure the details you input will match your id/document.",
  },
  "fillup.err.nameRequired": {
    bisaya: "Kinahanglan ang first name ug last name.",
    en: "First name and last name are required.",
  },
  "fillup.err.nameFormat": {
    bisaya:
      "Ang ngalan kay letters ra (pwede accents), hyphen, apostrophe, period, ug middle dot.",
    en: "Name fields must contain letters only (accents allowed), plus hyphens, apostrophes, periods, and middle dots.",
  },
  "fillup.err.birthdateFormat": {
    bisaya: "Ang birthdate kay YYYY-MM-DD.",
    en: "Birthdate must use YYYY-MM-DD format.",
  },
  "fillup.err.sexInvalid": {
    bisaya: "Ang sex kay Male o Female.",
    en: "Sex must be either Male or Female.",
  },
  "fillup.err.addressRequired": {
    bisaya: "Kinahanglan ang address.",
    en: "Address is required.",
  },
  "fillup.err.contactInvalid": {
    bisaya: "Ibutang ang valid PH number (sama sa +639750443410).",
    en: "Please enter a valid PH contact number (e.g. +639750443410).",
  },
  "fillup.err.unableSave": {
    bisaya: "Dili ma-save ang personal info.",
    en: "Unable to save personal info.",
  },

  // -------------------------------------------------- medical background
  "medicalbg.category.allergyFood": {
    bisaya: "Allergy (Pagkaon)",
    en: "Allergy (Food)",
  },
  "medicalbg.category.allergyDrug": {
    bisaya: "Allergy (Tambal)",
    en: "Allergy (Drug)",
  },
  "medicalbg.category.condition": {
    bisaya: "Kondisyon",
    en: "Condition",
  },
  "medicalbg.category.historyPresentIllness": {
    bisaya: "History / Present Illness",
    en: "History / Present Illness",
  },
  "medicalbg.category.familySocialHistory": {
    bisaya: "Family / Social History",
    en: "Family / Social History",
  },
  "medicalbg.category.surgicalHistory": {
    bisaya: "Surgical History",
    en: "Surgical History",
  },
  "medicalbg.title": {
    bisaya: "Medical background",
    en: "Medical background",
  },
  "medicalbg.headerSubOnboarding": {
    bisaya: "Step 2 sa 3 · Idugang ang allergies ug conditions (optional).",
    en: "Step 2 of 3 · Add allergies and conditions (optional).",
  },
  "medicalbg.headerSubDefault": {
    bisaya: "Idugang ang allergies ug conditions anytime.",
    en: "Add allergies and conditions anytime.",
  },
  "medicalbg.err.loadFailed": {
    bisaya: "Dili ma-load ang medical background.",
    en: "Unable to load medical background.",
  },
  "medicalbg.err.nameRequired": {
    bisaya: "Ibutang ang name.",
    en: "Please enter a name.",
  },
  "medicalbg.err.saveFailed": {
    bisaya: "Dili ma-save ang entry.",
    en: "Unable to save entry.",
  },
  "medicalbg.err.deleteFailed": {
    bisaya: "Dili ma-delete ang entry.",
    en: "Unable to delete entry.",
  },
  "medicalbg.notice.deleted": { bisaya: "Na-delete.", en: "Deleted." },
  "medicalbg.card.eyebrow": { bisaya: "Idugang", en: "Add" },
  "medicalbg.card.subtitle": {
    bisaya:
      "Pwede ka mo-add og allergies o conditions karon, o i-blank lang ug padayon.",
    en: "You can add allergies or conditions now, or leave this blank and continue.",
  },
  "medicalbg.label.category": { bisaya: "Category", en: "Category" },
  "medicalbg.label.name": { bisaya: "Ngalan", en: "Name" },
  "medicalbg.label.diagnosisDate": {
    bisaya: "Diagnosis Date",
    en: "Diagnosis Date",
  },
  "medicalbg.label.procedureDate": {
    bisaya: "Procedure Date",
    en: "Procedure Date",
  },
  "medicalbg.label.notes": {
    bisaya: "Notes (optional)",
    en: "Notes (optional)",
  },
  "medicalbg.placeholder.name": {
    bisaya: "sama sa Penicillin, Asthma, Shellfish",
    en: "e.g. Penicillin, Asthma, Shellfish",
  },
  "medicalbg.placeholder.notes": {
    bisaya: "Dugang nga detalye",
    en: "Additional details",
  },
  "medicalbg.button.add": { bisaya: "Idugang", en: "Add entry" },
  "medicalbg.list.eyebrow": { bisaya: "Listahan", en: "List" },
  "medicalbg.list.title": { bisaya: "Imong entries", en: "Your entries" },
  "medicalbg.list.empty": {
    bisaya: "Wala pa'y entries.",
    en: "No entries yet.",
  },
  "medicalbg.list.hint": {
    bisaya: "I-tap ang Tangtang para magtangtang.",
    en: "Tap Delete to remove an entry.",
  },
  "medicalbg.item.diagnosed": {
    bisaya: "Diagnosed: {date}",
    en: "Diagnosed: {date}",
  },
  "medicalbg.item.procedure": {
    bisaya: "Procedure: {date}",
    en: "Procedure: {date}",
  },

  // ------------------------------------------------------------ verification
  "verify.title": { bisaya: "Verification", en: "Verification" },
  "verify.headerGreetingOnboarding": {
    bisaya:
      "Step 3 sa 3 · I-verify imong identity ug pwede mag-request og patient type.",
    en: "Step 3 of 3 · Verify your identity and optionally request a patient type.",
  },
  "verify.headerGreetingDefault": {
    bisaya: "I-verify imong identity o mag-request og patient type.",
    en: "Verify your identity or request a patient type.",
  },
  "verify.err.unableReadDoc": {
    bisaya: "Dili ma-read ang napili nga document.",
    en: "Unable to read selected document.",
  },
  "verify.err.unablePickDoc": {
    bisaya: "Dili makapili og document.",
    en: "Unable to pick a document.",
  },
  "verify.err.pendingExists": {
    bisaya: "Naa na kay pending verification request.",
    en: "You already have a pending verification request.",
  },
  "verify.err.uploadFirst": {
    bisaya: "Palihog upload og document una.",
    en: "Please upload a document first.",
  },
  "verify.err.submitFailed": {
    bisaya: "Dili ma-submit ang verification request.",
    en: "Unable to submit verification request.",
  },
  "verify.notice.submitted": {
    bisaya: "Na-submit ang verification request.",
    en: "Verification request submitted.",
  },
  "verify.err.reachServer": {
    bisaya: "Dili ma-reach ang server sa {url} ({detail}). Sulayi og usab.",
    en: "Cannot reach the server at {url} ({detail}). Please try again.",
  },
  "verify.err.tooManyRefreshes": {
    bisaya: "Palihog hulat og kadiyot ayha mo-refresh pag-usab.",
    en: "Please wait a moment before refreshing again.",
  },
  "verify.remarks.title": {
    bisaya: "Verification Remarks",
    en: "Verification Remarks",
  },
  "verify.remarks.fallback": {
    bisaya:
      "Na-reject ang imong previous request. Reviewha ang documents ug sulayi og usab.",
    en: "Your previous request was rejected. Please review your documents and try again.",
  },
  "verify.badge.verifiedAs": {
    bisaya:
      "Verified ka karon as {type}. Kung mo-submit kag laing verification, ma-overwrite kini ug kinahanglan i-approve pag-usab.",
    en: "You are currently verified as {type}. If you submit another verification, it will be overwritten and needs to be approved.",
  },
  "verify.badge.verified": {
    bisaya:
      "Verified ka karon. Kung mo-submit kag laing verification, ma-overwrite kini ug kinahanglan i-approve pag-usab.",
    en: "You are currently verified. If you submit another verification, it will be overwritten and needs to be approved.",
  },
  "verify.step1.title": {
    bisaya: "Pili sa Patient Type",
    en: "Select Patient Type",
  },
  "verify.step1.hint": {
    bisaya:
      "Ang `None` kay identity verification ra. Kinahanglan gihapon og document.",
    en: "`None` means identity verification only. A document is still required.",
  },
  "verify.step2.title": {
    bisaya: "Upload og Verification Document",
    en: "Upload Verification Document",
  },
  "verify.step2.hint": {
    bisaya:
      "Upload og klaro nga ID o supporting document. Kinahanglan kini bisan `None` ang patient type.",
    en: "Upload a clear ID or supporting document. This is required even when patient type is set to `None`.",
  },
  "verify.type.none": {
    bisaya: "Regular Verification",
    en: "Regular Verification",
  },
  "verify.type.pwd": { bisaya: "PWD", en: "PWD" },
  "verify.type.senior": { bisaya: "Senior", en: "Senior" },
  "verify.type.seniorFull": {
    bisaya: "Senior Citizen",
    en: "Senior Citizen",
  },
  "verify.type.pregnant": { bisaya: "Pregnant", en: "Pregnant" },
  "verify.type.hinterlands": {
    bisaya: "Hinterlands",
    en: "Hinterlands",
  },
  "verify.badge.preselectedType": {
    bisaya:
      "Ang imong patient type gi-set na sa staff: {type}. I-upload lang ang imong ID.",
    en: "Your patient type was set by staff: {type}. Just upload your ID.",
  },
  "verify.type.verifiedPatient": {
    bisaya: "usa ka verified patient",
    en: "a verified patient",
  },
  "verify.upload.tap": {
    bisaya: "I-tap para mopili og document",
    en: "Tap to select document",
  },
  "verify.upload.supports": {
    bisaya: "Supports JPG, JPEG, PNG, PDF, DOC, DOCX",
    en: "Supports JPG, JPEG, PNG, PDF, DOC, DOCX",
  },
  "verify.preview.selected": {
    bisaya: "Napili nga document",
    en: "Selected document",
  },
  "verify.preview.ready": {
    bisaya: "Ready na i-upload",
    en: "Ready to upload",
  },
  "verify.preview.latest": {
    bisaya: "Pinakabag-o nga na-upload",
    en: "Latest uploaded document",
  },
  "verify.preview.uploadedThisSession": {
    bisaya: "Na-upload karong session",
    en: "Uploaded in this session",
  },
  "verify.preview.current": {
    bisaya: "Karon nga na-upload nga document",
    en: "Current uploaded document",
  },
  "verify.preview.pendingReview": {
    bisaya: "Pending review",
    en: "Pending review",
  },
  "verify.preview.status": {
    bisaya: "Status: {status}",
    en: "Status: {status}",
  },
  "verify.submit.pending": {
    bisaya: "Pending verification",
    en: "Pending verification",
  },
  "verify.submit.submit": { bisaya: "I-submit", en: "Submit" },
  "verify.submit.submitVerification": {
    bisaya: "I-submit ang verification",
    en: "Submit verification",
  },
  "verify.submit.waitNotice": {
    bisaya: "Palihog hulat sa admin/Staff review.",
    en: "Please wait for admin/Staff review.",
  },
  "verify.history.badge": { bisaya: "History", en: "History" },
  "verify.history.title": {
    bisaya: "Recent Requests",
    en: "Recent Requests",
  },
  "verify.history.empty": {
    bisaya: "Wala'y verification requests.",
    en: "No verification requests found.",
  },
  "verify.history.pending": { bisaya: "Pending", en: "Pending" },
  "verify.modal.title": {
    bisaya: "I-overwrite ang verification?",
    en: "Overwrite verification?",
  },
  "verify.modal.text": {
    bisaya:
      "Verified ka na as {type}, sigurado ka nga mo-request og laing verification ug i-overwrite kini?",
    en: "You are verified already as {type}, are you sure you want to request another verification and overwrite it?",
  },
  "verify.modal.cancel": { bisaya: "Cancel", en: "Cancel" },
  "verify.modal.confirm": { bisaya: "Oo, padayon", en: "Yes, continue" },

  // -------------------------------------------------------------- settings
  "settings.preferences": { bisaya: "Preferences", en: "Preferences" },
  "settings.languageSub": {
    bisaya: "Pili sa pinulongan gamiton sa app.",
    en: "Choose the language used in the app.",
  },
  "settings.voice": {
    bisaya: "Tingog sa queue",
    en: "Queue voice alerts",
  },
  "settings.voiceSub": {
    bisaya: "Isulti ang imong posisyon sa linya.",
    en: "Say your queue position out loud.",
  },
  "settings.voiceSample": {
    bisaya: "Naka-on na ang tingog sa queue.",
    en: "Queue voice alerts are on.",
  },
  "settings.voiceHint": {
    bisaya:
      "Kung gusto nimo mas klaro ang Bisaya, i-install ang Filipino nga tingog sa settings sa imong telepono.",
    en: "For clearer Bisaya, install the Filipino voice in your phone's settings.",
  },

  // ----------------------------------------------------- dashboard header
  "dashboard.greeting.morning": {
    bisaya: "Maayong buntag",
    en: "Good morning",
  },
  "dashboard.greeting.afternoon": {
    bisaya: "Maayong hapon",
    en: "Good afternoon",
  },
  "dashboard.greeting.evening": {
    bisaya: "Maayong gabii",
    en: "Good evening",
  },

  // -------------------------------------------------------------- dashboard
  "dashboard.welcome": {
    bisaya: "Welcome sa Opol Primary Care Facility",
    en: "Welcome to Opol Primary Care Facility",
  },
  "dashboard.patient": { bisaya: "Patient", en: "Patient" },
  "dashboard.none": { bisaya: "Wala", en: "None" },
  "dashboard.nothingScheduled": {
    bisaya: "Wala'y naka-schedule",
    en: "Nothing scheduled",
  },
  "dashboard.pendingPayment": {
    bisaya: "Pending payment",
    en: "Pending payment",
  },
  "dashboard.notifications": {
    bisaya: "Notifications",
    en: "Notifications",
  },
  "dashboard.notifications.latest": {
    bisaya: "Latest {count} updates",
    en: "Latest {count} updates",
  },
  "dashboard.notifications.empty": {
    bisaya: "Wala pa'y notifications",
    en: "No notifications yet",
  },
  "dashboard.notifications.emptyHint": {
    bisaya:
      "Dinhi makita ang latest updates sa imong appointment, queue, ug account.",
    en: "Your latest appointment, queue, and account updates will appear here.",
  },
  "dashboard.notifications.markAll": {
    bisaya: "Markahan tanan nga nabasa",
    en: "Mark all as read",
  },
  "dashboard.seeMore": { bisaya: "Tan-awa tanan", en: "See more" },
  "dashboard.seeAllDependents": {
    bisaya: "Tan-awa tanan dependents",
    en: "See all dependents",
  },
  "dashboard.dependent.label": { bisaya: "Dependent", en: "Dependent" },
  "dashboard.dependent.family": { bisaya: "Pamilya", en: "Family" },
  "dashboard.dependent.inQueue": {
    bisaya: "Naa sa queue karon",
    en: "In queue today",
  },
  "dashboard.dependent.upcomingAppointment": {
    bisaya: "Upcoming appointment",
    en: "Upcoming appointment",
  },
  "dashboard.position": {
    bisaya: "Position {position}",
    en: "Position {position}",
  },
  "dashboard.positionInLine": {
    bisaya: "Position {position} sa linya",
    en: "Position {position} in line",
  },
  "dashboard.yourPosition": {
    bisaya: "Imong position: {position}",
    en: "Your position: {position}",
  },
  "dashboard.statusLine": {
    bisaya: "Status: {status}",
    en: "Status: {status}",
  },
  "dashboard.queue.reason": {
    bisaya: "Rason: {reason}",
    en: "Reason: {reason}",
  },
  "dashboard.stat.upcoming": {
    bisaya: "UPCOMING APPOINTMENTS",
    en: "UPCOMING APPOINTMENTS",
  },
  "dashboard.stat.balance": {
    bisaya: "PENDING PAYMENT",
    en: "PENDING PAYMENT",
  },
  "dashboard.stat.due": { bisaya: "bayranan", en: "due" },
  "dashboard.stat.settled": { bisaya: "bayad na tanan", en: "all settled" },
  "dashboard.queue.consultation": {
    bisaya: "Consultation",
    en: "Consultation",
  },
  "dashboard.queue.laboratory": { bisaya: "Laboratory", en: "Laboratory" },
  "dashboard.status.eyebrow.queues": {
    bisaya: "Imong consultation & laboratory queues",
    en: "Your consultation & laboratory queues",
  },
  "dashboard.status.eyebrow.consultationQueue": {
    bisaya: "Imong consultation queue",
    en: "Your consultation queue",
  },
  "dashboard.status.eyebrow.laboratoryQueue": {
    bisaya: "Imong laboratory queue",
    en: "Your laboratory queue",
  },
  "dashboard.status.eyebrow.appointment": {
    bisaya: "Imong appointment karon",
    en: "Your appointment today",
  },
  "dashboard.status.eyebrow.empty": {
    bisaya: "Clear pa karon",
    en: "All clear for now",
  },
  "dashboard.status.footer.queues": {
    bisaya:
      "Separate lines ang consultation ug laboratory. I-tap ang usa ka line para ablihon.",
    en: "Consultation and laboratory are separate lines. Tap a line to open it.",
  },
  "dashboard.status.footer.estimatedWait": {
    bisaya: "Estimated waiting time: {minutes} min · {doctor}",
    en: "Estimated waiting time: {minutes} min · {doctor}",
  },
  "dashboard.status.footer.doctor": {
    bisaya: "Imong doctor: {doctor}",
    en: "Your doctor: {doctor}",
  },
  "dashboard.status.footer.appointment": {
    bisaya: "I-tap para makita imong appointment.",
    en: "Tap to view your appointment.",
  },
  "dashboard.status.footer.payment": {
    bisaya: "Palihog adto sa billing para bayran kini nga amount.",
    en: "Please proceed to billing to settle this amount.",
  },
  "dashboard.status.footer.empty": {
    bisaya: "I-tap para mag-book og sunod nga visit.",
    en: "Tap to book your next visit.",
  },
  // The pending-payment card carries both states at once, so each pill names
  // which side it describes.
  "dashboard.statusCard.appointmentPill": {
    bisaya: "Appointment · {status}",
    en: "Appointment · {status}",
  },
  "dashboard.statusCard.paymentPill": {
    bisaya: "Bayad · {status}",
    en: "Payment · {status}",
  },
  // Spoken by the device while the app is open - see lib/queue-speech.ts.
  // {line} names the queue ("Consultation" / "Laboratory"), because the two
  // lines move independently. {position} arrives already worded: Bisaya gets
  // the ordinal ("una", "ika-upat", "ika-bayente uno"), English the number.
  "dashboard.voice.position": {
    bisaya: "{line}: ikaw naa sa {position} sa linya.",
    en: "{line}: you are number {position} in line.",
  },
  "dashboard.voice.yourTurn": {
    bisaya: "{line}: turno na nimo. Palihog adto na.",
    en: "{line}: it is your turn. Please proceed.",
  },
  // Skipped / on hold can happen anywhere in the line, so these are spoken
  // whatever the position is. The wording mirrors the notification the server
  // sends for the same two statuses.
  "dashboard.voice.skipped": {
    bisaya:
      "{line}: nalaktawan kadiyot ang imong puwesto sa linya ug tawagon ka pag-usab. Ikaw naa sa {position} sa linya.",
    en: "{line}: your queue entry was temporarily skipped and will be called again. You are number {position} in line.",
  },
  "dashboard.voice.skippedNoPosition": {
    bisaya:
      "{line}: nalaktawan kadiyot ang imong puwesto sa linya ug tawagon ka pag-usab.",
    en: "{line}: your queue entry was temporarily skipped and will be called again.",
  },
  "dashboard.voice.onHold": {
    bisaya:
      "{line}: gi-hold kadiyot ang imong puwesto sa linya. Ikaw naa sa {position} sa linya.",
    en: "{line}: your queue entry has been placed on hold. You are number {position} in line.",
  },
  "dashboard.voice.onHoldNoPosition": {
    bisaya: "{line}: gi-hold kadiyot ang imong puwesto sa linya.",
    en: "{line}: your queue entry has been placed on hold.",
  },
  "dashboard.voice.unqueued": {
    bisaya: "{line}: wala ka sa queue.",
    en: "{line}: you are not in the queue.",
  },
  "dashboard.queueStatus.waiting": {
    bisaya: "Nagpaabot",
    en: "Waiting",
  },
  "dashboard.queueStatus.nowServing": {
    bisaya: "Giserbisyuhan na",
    en: "Now serving",
  },
  "dashboard.queueStatus.skipped": { bisaya: "Na-skip", en: "Skipped" },
  "dashboard.queueStatus.onHold": { bisaya: "On hold", en: "On hold" },
  "dashboard.queueStatus.unqueued": {
    bisaya: "Wala gi queue",
    en: "Unqueued",
  },
  "dashboard.queueStatus.awaitingPayment": {
    bisaya: "Nagpaabot sa bayad",
    en: "Awaiting payment",
  },
  "dashboard.queueStatus.done": { bisaya: "Done", en: "Done" },
  "dashboard.queueStatus.cancelled": { bisaya: "Cancelled", en: "Cancelled" },
  "dashboard.queueStatus.noShow": { bisaya: "Wala ni-appear", en: "No show" },
  "dashboard.queueStatus.inLine": { bisaya: "Naa sa linya", en: "In line" },
  "dashboard.hero.skipped": { bisaya: "Na-skip ka", en: "You've been skipped" },
  "dashboard.hero.onHold": {
    bisaya: "Gi-on hold ka",
    en: "You've been put on hold",
  },
  "dashboard.actions.title": {
    bisaya: "Unsa imong gusto buhaton?",
    en: "What would you like to do?",
  },
  "dashboard.actions.bookAppointment": {
    bisaya: "Book Appointment",
    en: "Book Appointment",
  },
  "dashboard.actions.bookAppointmentSub": {
    bisaya: "Mag-schedule og bag-ong appointment sa imong doctor.",
    en: "Schedule a new appointment with your doctor.",
  },
  "dashboard.actions.appointments": {
    bisaya: "Appointments",
    en: "Appointments",
  },
  "dashboard.actions.appointmentsSub": {
    bisaya: "I-manage imong appointments ug history.",
    en: "Manage your appointments & history.",
  },
  "dashboard.actions.transactions": {
    bisaya: "Transactions",
    en: "Transactions",
  },
  "dashboard.actions.transactionsSub": {
    bisaya: "Tan-awa imong payments ug billing history.",
    en: "Review your payments and billing history.",
  },
  "dashboard.actions.records": {
    bisaya: "Records & History",
    en: "Records & History",
  },
  "dashboard.actions.recordsSub": {
    bisaya: "Tan-awa imong medical records ug history.",
    en: "View your medical records and history.",
  },
  "dashboard.billing.allPaid": {
    bisaya: "Bayad na tanan awaiting_payment bills",
    en: "All awaiting_payment bills are already paid",
  },
  "dashboard.dateUnavailable": {
    bisaya: "Wala'y date",
    en: "Date unavailable",
  },
  "dashboard.timeUnavailable": {
    bisaya: "Wala'y time",
    en: "Time unavailable",
  },
  "dashboard.err.loadFailed": {
    bisaya: "Dili ma-load ang dashboard.",
    en: "Unable to load dashboard.",
  },

  // ------------------------------------------------------- appointments
  "appointments.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "appointments.title": { bisaya: "Appointments", en: "Appointments" },
  "appointments.subtitle": {
    bisaya: "Imong upcoming visits ug booking history.",
    en: "Your upcoming visits and booking history.",
  },
  "appointments.tab.upcoming": {
    bisaya: "Upcoming Appointments",
    en: "Upcoming Appointments",
  },
  "appointments.tab.history": { bisaya: "History", en: "History" },
  "appointments.dependents": { bisaya: "Dependents", en: "Dependents" },
  "appointments.dependent": { bisaya: "Dependent", en: "Dependent" },
  "appointments.next": { bisaya: "Next", en: "Next" },
  "appointments.loading": {
    bisaya: "Ga-load sa appointments...",
    en: "Loading appointments...",
  },
  "appointments.count.upcomingOne": {
    bisaya: "{count} upcoming appointment",
    en: "{count} upcoming appointment",
  },
  "appointments.count.upcomingMany": {
    bisaya: "{count} ka upcoming appointments",
    en: "{count} upcoming appointments",
  },
  "appointments.count.pastOne": {
    bisaya: "{count} past appointment",
    en: "{count} past appointment",
  },
  "appointments.count.pastMany": {
    bisaya: "{count} ka past appointments",
    en: "{count} past appointments",
  },
  "appointments.count.dependentsSuffix": {
    bisaya: " · dependents",
    en: " · dependents",
  },
  "appointments.empty.upcomingTitle": {
    bisaya: "Wala'y upcoming appointments",
    en: "No upcoming appointments",
  },
  "appointments.empty.historyTitle": {
    bisaya: "Wala'y appointment history",
    en: "No appointment history",
  },
  "appointments.empty.dateRange": {
    bisaya: "Wala'y appointments sa napili nga dates.",
    en: "No appointments fall inside the selected dates.",
  },
  "appointments.empty.dependents": {
    bisaya: "Wala'y scheduled appointments sa imong dependents dinhi.",
    en: "No scheduled appointments for your dependents here.",
  },
  "appointments.empty.upcomingText": {
    bisaya: "Ang confirmed scheduled appointments nimo makita dinhi.",
    en: "Scheduled appointments you have confirmed will appear here.",
  },
  "appointments.empty.historyText": {
    bisaya: "Tanang past appointment makita dinhi, bisan unsa ang status.",
    en: "Every past appointment shows here, whatever its status.",
  },
  "appointments.loadMore": {
    bisaya: "Load {count} pa",
    en: "Load {count} more",
  },
  "appointments.servicesNotSpecified": {
    bisaya: "Wala pa na-specify ang service details.",
    en: "Service details not specified yet.",
  },
  "appointments.showLess": { bisaya: "Show less", en: "Show less" },
  "appointments.showAllServices": {
    bisaya: "Show tanan {count} services",
    en: "Show all {count} services",
  },
  "appointments.hide": { bisaya: "Hide", en: "Hide" },
  "appointments.details": { bisaya: "Details", en: "Details" },
  "appointments.appointmentFor": {
    bisaya: 'Appointment para kang "{name}"',
    en: 'Appointment for "{name}"',
  },
  "appointments.reasonLabel": {
    bisaya: "Reason for Visit",
    en: "Reason for Visit",
  },
  "appointments.reasonNotProvided": {
    bisaya: "Wala gihatag ang reason for visit.",
    en: "Reason for visit not provided.",
  },
  "appointments.doctorFallback": { bisaya: "Doktor", en: "Doctor" },
  "appointments.queueNumber": {
    bisaya: "Queue #{number}",
    en: "Queue #{number}",
  },
  "appointments.forDependent": {
    bisaya: "Para kang {name} (dependent)",
    en: "For {name} (dependent)",
  },
  "appointments.requestCancellation": {
    bisaya: "Request cancellation",
    en: "Request cancellation",
  },
  "appointments.cancelPendingNote": {
    bisaya:
      "Duol na kaayo kini nga visit para i-cancel dayon, mao reviewhon sa reception ang imong cancellation request.",
    en: "This visit is too close to cancel outright, so reception is reviewing your cancellation request.",
  },
  "appointments.status.cancellationRequested": {
    bisaya: "Cancellation requested",
    en: "Cancellation requested",
  },
  "appointments.status.confirmed": { bisaya: "Confirmed", en: "Confirmed" },
  "appointments.status.pending": { bisaya: "Pending", en: "Pending" },
  "appointments.status.awaitingPayment": {
    bisaya: "Awaiting payment",
    en: "Awaiting payment",
  },
  "appointments.status.inProgress": {
    bisaya: "In progress",
    en: "In progress",
  },
  "appointments.status.completed": { bisaya: "Completed", en: "Completed" },
  "appointments.status.cancelled": { bisaya: "Cancelled", en: "Cancelled" },
  "appointments.status.noShow": { bisaya: "No show", en: "No show" },
  "appointments.status.unknown": { bisaya: "Unknown", en: "Unknown" },
  "appointments.type.scheduled": { bisaya: "Scheduled", en: "Scheduled" },
  "appointments.type.walkIn": { bisaya: "Walk-in", en: "Walk-in" },
  "appointments.cancelModal.title": {
    bisaya: "I-cancel kini nga appointment?",
    en: "Cancel this appointment?",
  },
  "appointments.cancelModal.approvalText": {
    bisaya:
      "Kulang sa 24 hours ang visit, so kinahanglan i-approve sa reception ang cancellation. Magpabilin confirmed ang imong booking hangtod ma-approve.",
    en: "This visit is less than 24 hours away, so reception has to approve the cancellation. Your booking stays confirmed until they do.",
  },
  "appointments.cancelModal.immediateText": {
    bisaya:
      "I-cancel dayon kini nga appointment. Pwede ka mag-book og bag-o pagkahuman.",
    en: "This appointment will be cancelled right away. You can book a new one afterwards.",
  },
  "appointments.cancelModal.keep": {
    bisaya: "Keep appointment",
    en: "Keep appointment",
  },
  "appointments.cancelModal.sending": {
    bisaya: "Ga-send...",
    en: "Sending...",
  },
  "appointments.cancelModal.sendRequest": {
    bisaya: "Send request",
    en: "Send request",
  },
  "appointments.cancelModal.confirmCancel": {
    bisaya: "Cancel appointment",
    en: "Cancel appointment",
  },
  "appointments.err.unableToLoad": {
    bisaya: "Dili ma-load ang appointments.",
    en: "Unable to load appointments.",
  },
  "appointments.err.unableToCancel": {
    bisaya: "Dili ma-cancel kini nga appointment.",
    en: "Unable to cancel this appointment.",
  },
  "appointments.notice.cancelled": {
    bisaya: "Na-cancel na ang imong appointment.",
    en: "Your appointment has been cancelled.",
  },

  // ------------------------------------------------------- transactions
  "transactions.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "transactions.title": { bisaya: "Mga Transaksyon", en: "Transactions" },
  "transactions.subtitle": {
    bisaya: "Imong mga bill, bayad ug resibo.",
    en: "Your bills, payments and receipts.",
  },
  "transactions.tab.pending": {
    bisaya: "Pending Payment",
    en: "Pending Payment",
  },
  "transactions.tab.history": {
    bisaya: "Transaction History",
    en: "Transaction History",
  },
  "transactions.status.paid": { bisaya: "Bayad na", en: "Paid" },
  "transactions.status.pending": {
    bisaya: "Pending payment",
    en: "Pending payment",
  },
  "transactions.status.failed": {
    bisaya: "Payment failed",
    en: "Payment failed",
  },
  "transactions.status.unknown": { bisaya: "Unknown", en: "Unknown" },
  "transactions.type.walkIn": { bisaya: "Walk-in", en: "Walk-in" },
  "transactions.type.scheduled": { bisaya: "Scheduled", en: "Scheduled" },
  "transactions.type.visit": { bisaya: "Visit", en: "Visit" },
  "transactions.discountType.senior": { bisaya: "Senior", en: "Senior" },
  "transactions.discountType.pwd": { bisaya: "PWD", en: "PWD" },
  "transactions.discountType.localResident": {
    bisaya: "Local Resident Subsidy",
    en: "Local Resident Subsidy",
  },
  "transactions.paymentMode.cash": { bisaya: "Cash", en: "Cash" },
  "transactions.paymentMode.gcash": { bisaya: "GCash", en: "GCash" },
  "transactions.paymentMode.card": { bisaya: "Card", en: "Card" },
  "transactions.dependent": { bisaya: "Dependent", en: "Dependent" },
  "transactions.details": { bisaya: "Detalye", en: "Details" },
  "transactions.hide": { bisaya: "Tagoa", en: "Hide" },
  "transactions.seeReceipt": {
    bisaya: "Tan-awa ang resibo",
    en: "See receipt",
  },
  "transactions.referenceNo": { bisaya: "Reference No.", en: "Reference No." },
  "transactions.paymentMode": { bisaya: "Payment Mode", en: "Payment Mode" },
  "transactions.amount": { bisaya: "Amount", en: "Amount" },
  "transactions.discount": { bisaya: "Discount", en: "Discount" },
  "transactions.netPayable": { bisaya: "Net Payable", en: "Net Payable" },
  "transactions.moneyPaid": { bisaya: "Money Paid", en: "Money Paid" },
  "transactions.change": { bisaya: "Sukli", en: "Change" },
  "transactions.appointmentStatus": {
    bisaya: "Appointment Status",
    en: "Appointment Status",
  },
  "transactions.reasonForVisit": {
    bisaya: "Reason for Visit",
    en: "Reason for Visit",
  },
  "transactions.discountNone": { bisaya: "Wala", en: "None" },
  "transactions.loading": {
    bisaya: "Ga-load sa transactions...",
    en: "Loading transactions...",
  },
  "transactions.count.one": {
    bisaya: "{count} transaction available",
    en: "{count} transaction available",
  },
  "transactions.count.many": {
    bisaya: "{count} ka transactions available",
    en: "{count} transactions available",
  },
  "transactions.loadMore": {
    bisaya: "Load {count} pa",
    en: "Load {count} more",
  },
  "transactions.empty.dateRange": {
    bisaya: "Wala'y sulod sa napili nga dates.",
    en: "Nothing in the selected date range.",
  },
  "transactions.empty.pendingTitle": {
    bisaya: "Wala'y pending",
    en: "No pending payments",
  },
  "transactions.empty.pendingText": {
    bisaya: "Wala kay balanse nga kinahanglan bayran.",
    en: "You have no outstanding balance to settle.",
  },
  "transactions.empty.historyTitle": {
    bisaya: "Wala'y history",
    en: "No transactions yet",
  },
  "transactions.empty.historyText": {
    bisaya: "Makita dinhi ang imong mga bayad.",
    en: "Your payment history will appear here.",
  },
  "transactions.dateUnavailable": {
    bisaya: "Date unavailable",
    en: "Date unavailable",
  },
  "transactions.doctorFallback": { bisaya: "Doktor", en: "Doctor" },
  "transactions.patientFallback": { bisaya: "Pasyente", en: "Patient" },
  "transactions.servicesNone": {
    bisaya: "Wala'y naka-record nga services",
    en: "No services recorded",
  },
  "transactions.reasonFallback": {
    bisaya: "Clinic visit",
    en: "Clinic visit",
  },
  "transactions.err.unableToLoad": {
    bisaya: "Dili ma-load ang transactions.",
    en: "Unable to load transactions.",
  },

  // ---------------------------------------------------------------- records
  "records.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "records.title": { bisaya: "Mga Record", en: "Records" },
  "records.subtitle": {
    bisaya: "Tan-awa imong visit history ug prescriptions.",
    en: "Review your visit history and prescriptions.",
  },
  "records.tab.visits": { bisaya: "Visit History", en: "Visit History" },
  "records.tab.prescriptions": { bisaya: "Prescription", en: "Prescription" },
  "records.tab.labResult": { bisaya: "Lab Result", en: "Lab Result" },
  "records.labTab.xray": { bisaya: "X-Ray", en: "X-Ray" },
  "records.labTab.ultrasound": { bisaya: "Ultrasound", en: "Ultrasound" },
  "records.labTab.laboratory": { bisaya: "Laboratory", en: "Laboratory" },
  "records.badge.dependent": { bisaya: "Dependent", en: "Dependent" },
  "records.loadingHistory": {
    bisaya: "Ga-load sa history...",
    en: "Loading history...",
  },
  "records.count.visitOne": {
    bisaya: "{count} ka visit ang available",
    en: "{count} visit entry available",
  },
  "records.count.visitMany": {
    bisaya: "{count} ka visits ang available",
    en: "{count} visit entries available",
  },
  "records.count.prescriptionOne": {
    bisaya: "{count} ka prescription ang available",
    en: "{count} prescription entry available",
  },
  "records.count.prescriptionMany": {
    bisaya: "{count} ka prescriptions ang available",
    en: "{count} prescription entries available",
  },
  "records.loadMore": { bisaya: "Load {count} pa", en: "Load {count} more" },
  "records.action.summary": { bisaya: "Summary", en: "Summary" },
  "records.action.printReceipt": {
    bisaya: "Print resibo",
    en: "Print receipt",
  },
  "records.label.diagnosis": { bisaya: "Diagnosis", en: "Diagnosis" },
  "records.label.treatmentNotes": {
    bisaya: "Treatment Notes",
    en: "Treatment Notes",
  },
  "records.label.prescriptionItems": {
    bisaya: "Prescription Items",
    en: "Prescription Items",
  },
  "records.label.medicines": { bisaya: "Medicines", en: "Medicines" },
  "records.label.medicine": { bisaya: "Medicine", en: "Medicine" },
  "records.label.dosage": { bisaya: "Dosage", en: "Dosage" },
  "records.label.freqShort": { bisaya: "Freq", en: "Freq" },
  "records.label.frequency": { bisaya: "Frequency", en: "Frequency" },
  "records.label.duration": { bisaya: "Duration", en: "Duration" },
  "records.label.instructions": { bisaya: "Instructions", en: "Instructions" },
  "records.label.payment": { bisaya: "Bayad", en: "Payment" },
  "records.empty.noDosage": {
    bisaya: "Wala'y dosage details",
    en: "No dosage details",
  },
  "records.empty.noPrescriptionItems": {
    bisaya: "Wala'y prescription items nga naka-record ni nga visit.",
    en: "No prescription items recorded for this visit.",
  },
  "records.empty.noMedicines": {
    bisaya: "Wala'y medicines nga naka-record.",
    en: "No medicine items recorded.",
  },
  "records.empty.visitHistory": {
    bisaya: "Wala'y nakit-an nga visit history.",
    en: "No visit history found.",
  },
  "records.empty.visitHistoryRange": {
    bisaya: "Wala'y visit history sa napili nga dates.",
    en: "No visit history falls inside the selected dates.",
  },
  "records.empty.prescriptionHistory": {
    bisaya: "Wala'y nakit-an nga prescription history.",
    en: "No prescription history found.",
  },
  "records.empty.prescriptionHistoryRange": {
    bisaya: "Wala'y prescription history sa napili nga dates.",
    en: "No prescription history falls inside the selected dates.",
  },
  "records.empty.visitTitle": {
    bisaya: "Wala'y visit",
    en: "No visits yet",
  },
  "records.empty.prescriptionTitle": {
    bisaya: "Wala'y prescription",
    en: "No prescriptions yet",
  },
  "records.empty.labTitle": {
    bisaya: "Wala'y lab result",
    en: "No lab results yet",
  },
  "records.empty.xray": {
    bisaya: "Wala'y X-Ray records nga nakit-an.",
    en: "No X-Ray records found.",
  },
  "records.empty.xrayRange": {
    bisaya: "Wala'y X-Ray records sa napili nga dates.",
    en: "No X-Ray records on the selected dates.",
  },
  "records.empty.ultrasound": {
    bisaya: "Wala'y Ultrasound records nga nakit-an.",
    en: "No Ultrasound records found.",
  },
  "records.empty.ultrasoundRange": {
    bisaya: "Wala'y Ultrasound records sa napili nga dates.",
    en: "No Ultrasound records on the selected dates.",
  },
  "records.empty.laboratory": {
    bisaya: "Wala'y Laboratory records nga nakit-an.",
    en: "No Laboratory records found.",
  },
  "records.empty.laboratoryRange": {
    bisaya: "Wala'y Laboratory records sa napili nga dates.",
    en: "No Laboratory records on the selected dates.",
  },
  "records.err.loadHistory": {
    bisaya: "Dili ma-load ang records history.",
    en: "Unable to load records history.",
  },
  "records.err.loadMore": {
    bisaya: "Dili ma-load ang mas daghan nga records.",
    en: "Unable to load more records.",
  },
  "records.err.diagnostic": {
    bisaya: "Dili ma-load ang diagnostic records. Sulayi og usab.",
    en: "Unable to load diagnostic records. Please try again.",
  },
  "records.err.diagnosticInline": {
    bisaya: "Dili ma-load ang diagnostic records.",
    en: "Unable to load diagnostic records.",
  },
  "records.dateUnavailable": { bisaya: "Wala'y date", en: "Date unavailable" },
  "records.doctorFallback": { bisaya: "Doktor", en: "Doctor" },
  "records.patientFallback": { bisaya: "Pasyente", en: "Patient" },
  "records.medicineFallback": { bisaya: "Tambal", en: "Medicine" },
  "records.clinicVisit": { bisaya: "Clinic visit", en: "Clinic visit" },
  "records.noDiagnosis": {
    bisaya: "Wala'y diagnosis nga naka-record.",
    en: "No diagnosis recorded.",
  },
  "records.noTreatment": {
    bisaya: "Wala'y treatment notes nga naka-record.",
    en: "No treatment notes recorded.",
  },
  "records.noPrescriptionNotes": {
    bisaya: "Wala'y prescription notes nga naka-record.",
    en: "No prescription notes recorded.",
  },
  "records.paymentUnknown": { bisaya: "Unknown", en: "Unknown" },
  "records.type.walkIn": { bisaya: "Walk-in", en: "Walk-in" },
  "records.type.scheduled": { bisaya: "Scheduled", en: "Scheduled" },
  "records.type.visit": { bisaya: "Visit", en: "Visit" },

  // -------------------------------------------------------- queue history
  "queuehistory.loading": {
    bisaya: "Ga-load sa history…",
    en: "Loading history…",
  },
  "queuehistory.empty.title": {
    bisaya: "Wala pa'y queue history",
    en: "No queue history yet",
  },
  "queuehistory.empty.completedTitle": {
    bisaya: "Wala pa'y completed",
    en: "No completed queues yet",
  },
  "queuehistory.empty.cancelledTitle": {
    bisaya: "Wala pa'y cancelled",
    en: "No cancelled queues yet",
  },
  "queuehistory.empty.rangeTitle": {
    bisaya: "Wala'y sulod niini nga range",
    en: "Nothing in this range",
  },
  "queuehistory.empty.text": {
    bisaya: "Makita dinhi ang imong nahuman ug na-cancel nga queue numbers.",
    en: "Your finished and cancelled queue numbers will appear here.",
  },

  // ----------------------------------------------------------------- queue
  "queue.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "queue.title": { bisaya: "Numero sa Linya", en: "Queue Number" },
  "queue.subtitle": {
    bisaya: "I-track imong position sa linya, real time.",
    en: "Track your position in real time.",
  },
  "queue.loading": {
    bisaya: "Ga-load sa queue data…",
    en: "Loading queue data…",
  },
  "queue.notify.title": {
    bisaya: "Pahibaw-on ka namo!",
    en: "We'll notify you!",
  },
  "queue.notify.subtitle": {
    bisaya: "Makadawat ka og notification kung hapit na imong turn.",
    en: "You'll receive a notification when it's almost your turn.",
  },
  "queue.history": { bisaya: "History", en: "History" },
  "queue.services.title": { bisaya: "Mga serbisyo", en: "Services" },
  "queue.tab.nextInLine": { bisaya: "Sunod sa linya", en: "Next in line" },
  "queue.serving.none": {
    bisaya: "Wala'y giserbisyuhan",
    en: "Serving None",
  },
  "queue.empty.next": {
    bisaya: "Wala'y pasyente nga nagpaabot.",
    en: "No patients waiting.",
  },
  "queue.empty.hold": {
    bisaya: "Wala'y pasyente nga on hold.",
    en: "No patients on hold.",
  },
  "queue.count.waitingOne": {
    bisaya: "{count} ka pasyente ang nagpaabot",
    en: "{count} patient waiting",
  },
  "queue.count.waitingMany": {
    bisaya: "{count} ka pasyente ang nagpaabot",
    en: "{count} patients waiting",
  },
  "queue.count.onHoldOne": {
    bisaya: "{count} ka pasyente ang on hold",
    en: "{count} patient on hold",
  },
  "queue.count.onHoldMany": {
    bisaya: "{count} ka pasyente ang on hold",
    en: "{count} patients on hold",
  },
  "queue.positionInLine": {
    bisaya: "Position {position} sa linya",
    en: "Position in line: {position}",
  },
  "queue.positionNowServing": {
    bisaya: "Imong position: giserbisyuhan na",
    en: "Your position: now serving",
  },
  "queue.notInQueue": {
    bisaya: "Wala ka sa queue",
    en: "Not in queue",
  },
  "queue.hero.estWait": {
    bisaya: "Est. Waiting Time:",
    en: "Est. Waiting Time:",
  },
  "queue.hero.patientsAheadOne": {
    bisaya:
      "{count} ka pasyente ang naa sa unahan nimo, gikan sa mga service nga naka-book niini nga linya",
    en: "{count} patient ahead of you, counted from the services booked for this line",
  },
  "queue.hero.patientsAheadMany": {
    bisaya:
      "{count} ka pasyente ang naa sa unahan nimo, gikan sa mga service nga naka-book niini nga linya",
    en: "{count} patients ahead of you, counted from the services booked for this line",
  },
  "queue.hero.notInQueue": {
    bisaya:
      "Wala ka niini nga queue · {count} ang nagpaabot sa {line} line karon.",
    en: "You are not in this queue · {count} waiting on the {line} line today.",
  },
  "queue.hero.dependentEyebrow": {
    bisaya: "Dependent · {name}",
    en: "Dependent · {name}",
  },
  "queue.wait.calculating": { bisaya: "Ga-calculate…", en: "Calculating…" },
  "queue.wait.anyMoment": { bisaya: "Hapit na gyud", en: "Any moment now" },
  "queue.wait.minutes": { bisaya: "{minutes} min", en: "{minutes} min" },
  "queue.badge.you": { bisaya: "Ikaw", en: "You" },
  "queue.badge.dependent": {
    bisaya: "Imong dependent",
    en: "Your dependent",
  },
  "queue.doctorFallback": { bisaya: "Doktor", en: "Doctor" },
  "queue.patientFallback": { bisaya: "Pasyente", en: "Patient" },
  "queue.roomLabel": { bisaya: "[KWARTO {number}]", en: "[ROOM {number}]" },

  // --------------------------------------------------------------- booking
  "booking.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "booking.title": { bisaya: "Book Appointment", en: "Book Appointment" },
  "booking.headerSub": {
    bisaya: "Pag-request og visit, i-confirm sa clinic imong doctor ug time.",
    en: "Request a visit and the clinic will confirm your doctor and time.",
  },
  "booking.dependentBannerTitle": {
    bisaya: "Nag-book para sa dependent",
    en: "Booking for dependent",
  },
  "booking.dependentFallback": {
    bisaya: "Dependent #{id}",
    en: "Dependent #{id}",
  },
  "booking.stepLabel": { bisaya: "Step {step}", en: "Step {step}" },

  "booking.step.service": { bisaya: "Service", en: "Service" },
  "booking.step.serviceSub": {
    bisaya: "Pili og department, dayon pili og usa o daghan sa iyang services.",
    en: "Pick a department, then choose one or more of its services.",
  },
  "booking.step.date": { bisaya: "Date", en: "Date" },
  "booking.step.dateSub": {
    bisaya: "Pili sa imong preferred date. I-confirm sa clinic imong time.",
    en: "Pick your preferred date. The clinic will confirm your time.",
  },
  "booking.step.reason": { bisaya: "Reason", en: "Reason" },
  "booking.step.reasonSub": {
    bisaya:
      "Ang mugbo nga note makatabang sa clinic makasabot sa imong concern before sa visit.",
    en: "A short note helps the clinic understand your concern before the visit.",
  },

  "booking.departmentLabel": { bisaya: "Department", en: "Department" },
  "booking.servicePlaceholder": {
    bisaya: "Pili og department, dayon services",
    en: "Select a department, then services",
  },
  "booking.slideHint": {
    bisaya: "I-slide para makita tanan",
    en: "Slide to see more",
  },
  "booking.selectedServicesFallback": {
    bisaya: "Napili nga services",
    en: "Selected services",
  },
  "booking.moreServices": {
    bisaya: "+{count} pa nga services",
    en: "+{count} more services",
  },

  "booking.calendarBookedWarning": {
    bisaya: "Naa na kay booking sa {date}. Pili og laing adlaw.",
    en: "You already have a booking on {date}. Pick a different day.",
  },
  "booking.calendarHelper": {
    bisaya:
      "Gi-highlight ang mga adlaw nga naa na kay booking. I-assign sa clinic imong doctor ug time pagkahuman nimo mo-submit.",
    en: "Days you already have a booking on are highlighted. The clinic will assign your doctor and time after you submit the request.",
  },

  "booking.reasonPlaceholder": {
    bisaya: "Idugang og reason sa appointment",
    en: "Add a reason for the appointment",
  },
  "booking.submit": { bisaya: "I-submit ang Request", en: "Submit Request" },
  "booking.submittingRequest": {
    bisaya: "Ga-submit sa request...",
    en: "Submitting request...",
  },
  "booking.joinQueue": { bisaya: "Mo-join sa queue", en: "Join queue instead" },

  // The appointment-requests sheet: bookings still waiting on reception. Kept
  // apart from "booking.notice.*" because those count confirmed bookings only.
  "booking.requests.button": {
    bisaya: "Mga Appointment Request",
    en: "Appointment Requests",
  },
  "booking.requests.hintCount": {
    bisaya: "{count} naghulat og confirmation sa clinic",
    en: "{count} waiting for the clinic to confirm",
  },
  "booking.requests.hintNone": {
    bisaya: "Walay pending nga request",
    en: "No pending requests",
  },
  "booking.requests.title": {
    bisaya: "Mga Appointment Request",
    en: "Appointment Requests",
  },
  "booking.requests.subtitle": {
    bisaya: "Naghulat pa sa confirmation sa clinic",
    en: "Still waiting for the clinic to confirm",
  },
  "booking.requests.section": {
    bisaya: "Pending nga mga request",
    en: "Pending requests",
  },
  "booking.requests.item": {
    bisaya: "Request {number}",
    en: "Request {number}",
  },
  "booking.requests.empty": {
    bisaya: "Wala kay appointment request karon.",
    en: "You have no appointment requests right now.",
  },
  "booking.requests.close": { bisaya: "Isira", en: "Close" },

  "booking.notice.max": {
    bisaya:
      "Naa na nimo ang maximum nga {max} booked appointments. Humanon o i-cancel ang usa para maka-book pag-usab.",
    en: "You already have the maximum of {max} booked appointments. Complete or cancel one to book again.",
  },
  "booking.notice.existingOne": {
    bisaya:
      "Naa na kay {count} booked appointment. Pwede pa ka mo-book basta lahi nga adlaw.",
    en: "You already have {count} booked appointment. You can book another as long as it falls on a different day.",
  },
  "booking.notice.existingMany": {
    bisaya:
      "Naa na kay {count} booked appointments. Pwede pa ka mo-book basta lahi nga adlaw.",
    en: "You already have {count} booked appointments. You can book another as long as it falls on a different day.",
  },

  "booking.err.chooseService": {
    bisaya: "Pili og bisan usa ka service.",
    en: "Choose at least one service.",
  },
  "booking.err.chooseDate": {
    bisaya: "Pili sa imong preferred date.",
    en: "Choose your preferred date.",
  },
  "booking.err.addReason": {
    bisaya: "Idugang og mugbo nga reason sa visit.",
    en: "Add a short reason for the visit.",
  },
  "booking.err.dateBooked": {
    bisaya: "Naa nay booking ang {date}. Pili og laing adlaw.",
    en: "{date} already has a booking. Choose a different day.",
  },
  "booking.err.sameDepartment": {
    bisaya: "Kinahanglan pareho nga department ang tanang napili nga services.",
    en: "All selected services must stay under the same department.",
  },
  "booking.err.loadOpen": {
    bisaya: "Dili ma-load ang imong existing appointments.",
    en: "Unable to load your existing appointments.",
  },
  "booking.err.loadDepartments": {
    bisaya: "Dili ma-load ang departments.",
    en: "Unable to load departments.",
  },
  "booking.err.loadServices": {
    bisaya: "Dili ma-load ang services.",
    en: "Unable to load services.",
  },
  "booking.err.loadOptions": {
    bisaya: "Dili ma-load ang booking options.",
    en: "Unable to load booking options.",
  },
  "booking.err.book": {
    bisaya: "Dili maka-book og appointment.",
    en: "Unable to book appointment.",
  },
  "booking.notice.submitted": {
    bisaya:
      "Na-submit na ang appointment request. I-confirm sa clinic imong doctor ug time.",
    en: "Appointment request submitted. The clinic will confirm your doctor and time.",
  },

  "booking.pending.date": {
    bisaya: "Date to be confirmed",
    en: "Date to be confirmed",
  },
  "booking.pending.time": {
    bisaya: "Time to be confirmed",
    en: "Time to be confirmed",
  },
  "booking.pending.doctor": {
    bisaya: "Doctor to be assigned",
    en: "Doctor to be assigned",
  },

  "booking.confirm.titleExisting": {
    bisaya: "Mo-book og laing appointment?",
    en: "Book another appointment?",
  },
  "booking.confirm.titleNew": {
    bisaya: "I-confirm ang appointment request",
    en: "Confirm your appointment request",
  },
  "booking.confirm.subExistingOne": {
    bisaya: "Naa na kay {count} booked appointment.",
    en: "You already have {count} booked appointment.",
  },
  "booking.confirm.subExistingMany": {
    bisaya: "Naa na kay {count} booked appointments.",
    en: "You already have {count} booked appointments.",
  },
  "booking.confirm.subNew": {
    bisaya: "Reviewha ang detalye before mo-submit.",
    en: "Review the details before submitting.",
  },
  "booking.confirm.existingSectionOne": {
    bisaya: "Imong existing appointment",
    en: "Your existing appointment",
  },
  "booking.confirm.existingSectionMany": {
    bisaya: "Imong existing appointments",
    en: "Your existing appointments",
  },
  "booking.confirm.newSection": {
    bisaya: "Bag-ong appointment request",
    en: "New appointment request",
  },
  "booking.confirm.questionExisting": {
    bisaya: "Sigurado ka nga mo-book og laing appointment?",
    en: "Are you sure you want to book another appointment?",
  },
  "booking.confirm.questionNew": {
    bisaya: "Sigurado ka nga i-submit kini nga appointment request?",
    en: "Are you sure you want to submit this appointment request?",
  },
  "booking.confirm.submit": {
    bisaya: "I-confirm ang booking",
    en: "Confirm booking",
  },
  "booking.confirm.submitting": {
    bisaya: "Ga-submit...",
    en: "Submitting...",
  },

  "booking.success.title": {
    bisaya: "Na-submit ang appointment request",
    en: "Appointment request submitted",
  },
  "booking.success.subtitle": {
    bisaya:
      "I-confirm sa clinic imong doctor ug time. Ma-track nimo kini nga request sa My Appointments.",
    en: "The clinic will confirm your doctor and time. You can track this request in My Appointments.",
  },

  "booking.sheet.departmentTitle": {
    bisaya: "Pili og department",
    en: "Select a department",
  },
  "booking.sheet.departmentSub": {
    bisaya:
      "Pilia ang department nga imong kinahanglan, dayon pili sa iyang services.",
    en: "Pick the department you need, then choose its services.",
  },
  "booking.sheet.serviceSub": {
    bisaya: "Pwede ka mopili og daghan nga services ubos niini nga department.",
    en: "You can choose multiple services under this department.",
  },
  "booking.sheet.searchDepartments": {
    bisaya: "Search og departments...",
    en: "Search departments...",
  },
  "booking.sheet.searchServices": {
    bisaya: "Search og services...",
    en: "Search services...",
  },
  "booking.sheet.noDepartments": {
    bisaya: "Walay department nga match sa imong search.",
    en: "No departments match your search.",
  },
  "booking.sheet.noServices": {
    bisaya: "Walay service nga match sa imong search.",
    en: "No services match your search.",
  },
  "booking.sheet.loadingDepartments": {
    bisaya: "Ga-load sa departments...",
    en: "Loading departments...",
  },
  "booking.sheet.loadingServices": {
    bisaya: "Ga-load sa services...",
    en: "Loading services...",
  },
  "booking.sheet.loadMore": {
    bisaya: "Pag-load og daghan pa ({count} total)",
    en: "Load more ({count} total)",
  },
  "booking.departmentServiceCountOne": {
    bisaya: "{count} ka service available",
    en: "{count} service available",
  },
  "booking.departmentServiceCountMany": {
    bisaya: "{count} ka services available",
    en: "{count} services available",
  },

  "booking.priceUnavailable": {
    bisaya: "Wala'y price",
    en: "Price unavailable",
  },
  "booking.durationUnavailable": {
    bisaya: "Wala'y duration",
    en: "Duration unavailable",
  },
  "booking.durationMins": { bisaya: "{count} mins", en: "{count} mins" },
  "booking.noDescription": {
    bisaya: "Walay description.",
    en: "No description provided.",
  },

  // ------------------------------------------------------------ dependents
  "dependents.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "dependents.title": { bisaya: "Mga Dependent", en: "Dependents" },
  "dependents.subtitle": {
    bisaya: "Tan-awa ang linked dependent accounts ug ilang records.",
    en: "View linked dependent accounts and their records.",
  },
  "dependents.overview.title": {
    bisaya: "Guardian care overview",
    en: "Guardian care overview",
  },
  "dependents.count.loading": {
    bisaya: "Ga-load sa linked dependents...",
    en: "Loading linked dependents...",
  },
  "dependents.count.empty": {
    bisaya: "Wala'y linked dependent accounts nga nakit-an.",
    en: "No linked dependent accounts found.",
  },
  "dependents.count.one": {
    bisaya: "{count} ka linked dependent",
    en: "{count} linked dependent",
  },
  "dependents.count.many": {
    bisaya: "{count} ka linked dependents",
    en: "{count} linked dependents",
  },
  "dependents.count.refreshing": {
    bisaya: "Ga-refresh sa dependent care status...",
    en: "Refreshing dependent care status...",
  },
  "dependents.loading": {
    bisaya: "Ga-load sa dependents...",
    en: "Loading dependents...",
  },
  "dependents.empty.title": {
    bisaya: "Wala'y naka-link nga dependent",
    en: "No dependents linked",
  },
  "dependents.empty.text": {
    bisaya: "Wala pa'y dependent profile nga naka-link niini nga account.",
    en: "This account does not have any dependent profile linked yet.",
  },
  "dependents.empty.activity": {
    bisaya:
      "Wala'y aktibong appointment, queue, o bill alang niini nga dependent.",
    en: "No active appointment, queue, or bill for this dependent.",
  },
  "dependents.err.loadFailed": {
    bisaya: "Dili ma-load ang dependents.",
    en: "Unable to load dependents.",
  },
  "dependents.err.overviewFailed": {
    bisaya: "Dili ma-load ang dependent care overview.",
    en: "Unable to load dependent care overview.",
  },
  "dependents.err.overviewNetwork": {
    bisaya: "Network error samtang ga-load sa dependent care overview.",
    en: "Network error while loading dependent care overview.",
  },
  "dependents.err.loadRecords": {
    bisaya: "Dili ma-load ang dependent records.",
    en: "Unable to load dependent records.",
  },
  "dependents.err.loadMore": {
    bisaya: "Dili ma-load ang mas daghan nga records.",
    en: "Unable to load more records.",
  },
  "dependents.reasonNotProvided": {
    bisaya: "Wala gihatag ang reason for visit.",
    en: "Reason for visit not provided.",
  },
  "dependents.loadingRecords": {
    bisaya: "Ga-load sa records...",
    en: "Loading records...",
  },
  "dependents.loadMore": {
    bisaya: "Load {count} pa",
    en: "Load {count} more",
  },
  "dependents.status.active": { bisaya: "Active", en: "Active" },
  "dependents.status.needsActivation": {
    bisaya: "Nagkinahanglan og activation",
    en: "Needs activation",
  },
  "dependents.linkedAs": {
    bisaya: "Linked as : {relationship}",
    en: "Linked as : {relationship}",
  },
  "dependents.queueBadge": { bisaya: "Queue {status}", en: "Queue {status}" },
  "dependents.familyChip": { bisaya: "Pamilya", en: "Family" },
  "dependents.activity.current": {
    bisaya: "Current activity",
    en: "Current activity",
  },
  "dependents.activity.inQueueToday": {
    bisaya: "Naa sa queue karon",
    en: "In queue today",
  },
  "dependents.activity.notYetInQueue": {
    bisaya: "Wala pa sa queue",
    en: "Not yet in queue",
  },
  "dependents.activity.splitLines": {
    bisaya: "Separate lines ang consultation ug laboratory.",
    en: "Consultation and laboratory are separate lines.",
  },
  "dependents.activity.consultationQueue": {
    bisaya: "Consultation queue",
    en: "Consultation queue",
  },
  "dependents.activity.laboratoryQueue": {
    bisaya: "Laboratory queue",
    en: "Laboratory queue",
  },
  "dependents.activity.positionInLine": {
    bisaya: "Position {position} sa linya",
    en: "Position {position} in line",
  },
  "dependents.activity.estWait": {
    bisaya: "Est. wait {minutes} mins",
    en: "Est. wait {minutes} mins",
  },
  "dependents.activity.proceedBilling": {
    bisaya: "Palihog adto sa billing",
    en: "Please proceed to billing",
  },
  "dependents.queue.consultation": {
    bisaya: "Consultation",
    en: "Consultation",
  },
  "dependents.queue.laboratory": { bisaya: "Laboratory", en: "Laboratory" },
  "dependents.tile.upcoming": {
    bisaya: "Upcoming appointment",
    en: "Upcoming appointment",
  },
  "dependents.tile.pendingPayment": {
    bisaya: "Pending payment",
    en: "Pending payment",
  },
  "dependents.tile.nothingScheduled": {
    bisaya: "Wala'y naka-schedule",
    en: "Nothing scheduled",
  },
  "dependents.tile.noPendingBill": {
    bisaya: "Wala'y pending bill",
    en: "No pending bill",
  },
  "dependents.tile.due": { bisaya: "bayranan", en: "Due" },
  "dependents.tile.settled": { bisaya: "bayad na tanan", en: "Settled" },
  "dependents.none": { bisaya: "Wala", en: "None" },
  "dependents.info.sex": { bisaya: "Sex", en: "Sex" },
  "dependents.info.contact": { bisaya: "Contact", en: "Contact" },
  "dependents.info.tracking": {
    bisaya: "Dependent tracking",
    en: "Dependent tracking",
  },
  "dependents.info.appointmentTracking": {
    bisaya: 'Dependent appointment: appointment para kang "{name}".',
    en: 'Dependent appointment: appointment for "{name}".',
  },
  "dependents.info.queueTracking": {
    bisaya: 'Naka-enable ang queue tracking para kang "{name}".',
    en: 'Queue tracking enabled for "{name}".',
  },
  "dependents.info.noTracking": {
    bisaya: 'Wala pa\'y aktibong appointment o queue entry para kang "{name}".',
    en: 'No active appointment or queue entry for "{name}" yet.',
  },
  "dependents.button.checkQueue": { bisaya: "Check Queue", en: "Check Queue" },
  "dependents.button.createAppointment": {
    bisaya: "Create Appointment",
    en: "Create Appointment",
  },
  "dependents.button.trackAppointments": {
    bisaya: "Track Appointments",
    en: "Track Appointments",
  },
  "dependents.button.viewRecords": {
    bisaya: "Tan-awa ang Records",
    en: "View Records",
  },
  "dependents.button.hideRecords": {
    bisaya: "Tagoa ang Records",
    en: "Hide Records",
  },
  "dependents.button.showMore": {
    bisaya: "Ipakita ang uban",
    en: "Show more",
  },
  "dependents.button.showLess": {
    bisaya: "Ipakita ang menos",
    en: "Show less",
  },
  "dependents.tab.visits": {
    bisaya: "Visits ({count})",
    en: "Visits ({count})",
  },
  "dependents.tab.vitals": {
    bisaya: "Vitals ({count})",
    en: "Vitals ({count})",
  },
  "dependents.tab.prescriptions": {
    bisaya: "Prescriptions ({count})",
    en: "Prescriptions ({count})",
  },
  "dependents.records.title.visits": {
    bisaya: "Visit history",
    en: "Visit history",
  },
  "dependents.records.title.vitals": {
    bisaya: "Vitals history",
    en: "Vitals history",
  },
  "dependents.records.title.prescriptions": {
    bisaya: "Prescriptions history",
    en: "Prescriptions history",
  },
  "dependents.records.countOne": {
    bisaya: "{count} ka {tab} ang available",
    en: "{count} {tab} entry available",
  },
  "dependents.records.countMany": {
    bisaya: "{count} ka {tab} ang available",
    en: "{count} {tab} entries available",
  },
  "dependents.label.reasonForVisit": {
    bisaya: "Reason for visit",
    en: "Reason for visit",
  },
  "dependents.label.diagnosis": { bisaya: "Diagnosis", en: "Diagnosis" },
  "dependents.label.treatmentNotes": {
    bisaya: "Treatment Notes",
    en: "Treatment Notes",
  },
  "dependents.label.prescriptionItems": {
    bisaya: "Prescription Items",
    en: "Prescription Items",
  },
  "dependents.label.dosage": { bisaya: "Dosage", en: "Dosage" },
  "dependents.label.freq": { bisaya: "Freq", en: "Freq" },
  "dependents.label.duration": { bisaya: "Duration", en: "Duration" },
  "dependents.label.medicines": { bisaya: "Medicines", en: "Medicines" },
  "dependents.label.payment": { bisaya: "Bayad", en: "Payment" },
  "dependents.label.appointmentDate": {
    bisaya: "Appointment date",
    en: "Appointment date",
  },
  "dependents.label.heightWeight": {
    bisaya: "Height / Weight",
    en: "Height / Weight",
  },
  "dependents.label.vitalsSummary": {
    bisaya: "Blood pressure / Temperature / Pulse",
    en: "Blood pressure / Temperature / Pulse",
  },
  "dependents.label.bmiCategory": {
    bisaya: "BMI category",
    en: "BMI category",
  },
  "dependents.empty.visits": {
    bisaya: "Wala'y nakit-an nga visit history.",
    en: "No visit history found.",
  },
  "dependents.empty.prescriptions": {
    bisaya: "Wala'y nakit-an nga prescription history.",
    en: "No prescription history found.",
  },
  "dependents.empty.vitals": {
    bisaya: "Wala'y nakit-an nga vitals history.",
    en: "No vitals history found.",
  },
  "dependents.empty.noDosage": {
    bisaya: "Wala'y dosage details",
    en: "No dosage details",
  },
  "dependents.empty.noPrescriptionItems": {
    bisaya: "Wala'y prescription items nga naka-record niini nga visit.",
    en: "No prescription items recorded for this visit.",
  },
  "dependents.empty.noMedicines": {
    bisaya: "Wala'y medicine items nga naka-record.",
    en: "No medicine items recorded.",
  },
  "dependents.action.summary": { bisaya: "Summary", en: "Summary" },
  "dependents.action.printReceipt": {
    bisaya: "Print resibo",
    en: "Print receipt",
  },
  "dependents.fallback.notProvided": {
    bisaya: "Wala gihatag",
    en: "Not provided",
  },
  "dependents.fallback.dateUnavailable": {
    bisaya: "Wala'y date",
    en: "Date unavailable",
  },
  "dependents.fallback.doctor": { bisaya: "Doktor", en: "Doctor" },
  "dependents.fallback.patient": { bisaya: "Pasyente", en: "Patient" },
  "dependents.fallback.clinicVisit": {
    bisaya: "Clinic visit",
    en: "Clinic visit",
  },
  "dependents.fallback.noDiagnosis": {
    bisaya: "Wala'y diagnosis nga naka-record.",
    en: "No diagnosis recorded.",
  },
  "dependents.fallback.noTreatment": {
    bisaya: "Wala'y treatment notes nga naka-record.",
    en: "No treatment notes recorded.",
  },
  "dependents.fallback.unknown": { bisaya: "Unknown", en: "Unknown" },
  "dependents.fallback.medicine": { bisaya: "Tambal", en: "Medicine" },
  "dependents.fallback.noLinkedAppointment": {
    bisaya: "Wala'y linked appointment",
    en: "No linked appointment",
  },
  "dependents.fallback.notRecorded": {
    bisaya: "Wala naka-record",
    en: "Not recorded",
  },
  "dependents.fallback.ageUnavailable": {
    bisaya: "Wala'y age",
    en: "Age unavailable",
  },
  "dependents.fallback.dependentId": {
    bisaya: "Dependent #{id}",
    en: "Dependent #{id}",
  },
  "dependents.age": { bisaya: "{age} ka tuig", en: "{age} yrs old" },
  "dependents.type.walkIn": { bisaya: "Walk-in", en: "Walk-in" },
  "dependents.type.scheduled": { bisaya: "Scheduled", en: "Scheduled" },
  "dependents.type.visit": { bisaya: "Visit", en: "Visit" },
  "dependents.apptStatus.confirmed": { bisaya: "Confirmed", en: "Confirmed" },
  "dependents.apptStatus.pending": { bisaya: "Pending", en: "Pending" },
  "dependents.apptStatus.awaitingPayment": {
    bisaya: "Awaiting payment",
    en: "Awaiting payment",
  },
  "dependents.apptStatus.completed": { bisaya: "Completed", en: "Completed" },
  "dependents.apptStatus.cancelled": { bisaya: "Cancelled", en: "Cancelled" },
  "dependents.apptStatus.noShow": { bisaya: "Wala ni-appear", en: "No show" },
  "dependents.apptStatus.unknown": { bisaya: "Unknown", en: "Unknown" },
  "dependents.paymentStatus.paid": { bisaya: "Bayad na", en: "Paid" },
  "dependents.paymentStatus.pending": {
    bisaya: "Pending payment",
    en: "Pending payment",
  },
  "dependents.paymentStatus.failed": {
    bisaya: "Payment failed",
    en: "Payment failed",
  },
  "dependents.queueStatus.waiting": { bisaya: "Nagpaabot", en: "Waiting" },
  "dependents.queueStatus.serving": {
    bisaya: "Giserbisyuhan na",
    en: "In service",
  },
  "dependents.queueStatus.done": { bisaya: "Done", en: "Done" },
  "dependents.queueStatus.cancelled": { bisaya: "Cancelled", en: "Cancelled" },
  "dependents.queueStatus.skipped": { bisaya: "Na-skip", en: "Skipped" },
  "dependents.queueStatus.onHold": { bisaya: "On hold", en: "On hold" },
  "dependents.queueStatus.unqueued": {
    bisaya: "Wala gi queue",
    en: "Unqueued",
  },
  "dependents.relationship.mother": { bisaya: "Inahan", en: "Mother" },
  "dependents.relationship.father": { bisaya: "Amahan", en: "Father" },
  "dependents.relationship.guardian": { bisaya: "Guardian", en: "Guardian" },
  "dependents.relationship.dependent": {
    bisaya: "Dependent",
    en: "Dependent",
  },
  "dependents.bmi.unavailable": { bisaya: "Unavailable", en: "Unavailable" },
  "dependents.bmi.underweight": {
    bisaya: "Underweight (Below 18.5)",
    en: "Underweight (Below 18.5)",
  },
  "dependents.bmi.normal": {
    bisaya: "Normal (18.5 - 24.9)",
    en: "Normal (18.5 - 24.9)",
  },
  "dependents.bmi.overweight": {
    bisaya: "Overweight (25.0 - 29.9)",
    en: "Overweight (25.0 - 29.9)",
  },
  "dependents.bmi.obese": {
    bisaya: "Obese (30 and above)",
    en: "Obese (30 and above)",
  },

  // ---------------------------------------------------------------- profile
  "profile.eyebrow": { bisaya: "Patient Portal", en: "Patient Portal" },
  "profile.title": { bisaya: "Profile", en: "Profile" },
  "profile.subtitle": {
    bisaya:
      "Tan-awa ang details sa imong account, profile image, ug health shortcuts.",
    en: "View your account details, profile image, and health shortcuts.",
  },
  "profile.noEmail": { bisaya: "Wala'y email", en: "No email on file" },
  "profile.uploading": { bisaya: "Ga-upload...", en: "Uploading..." },
  "profile.uploadImage": {
    bisaya: "I-upload ang Profile Image",
    en: "Upload Profile Image",
  },
  "profile.menu.personalInfo": { bisaya: "Personal info", en: "Personal info" },
  "profile.menu.personalInfoSub": {
    bisaya: "Tan-awa ug i-edit ang imong personal information",
    en: "View and edit your personal information",
  },
  "profile.menu.medicalBg": {
    bisaya: "Medical Background",
    en: "Medical Background",
  },
  "profile.menu.medicalBgSub": {
    bisaya: "Tan-awa ug i-update ang imong medical history",
    en: "View and update your medical history",
  },
  "profile.menu.verify": {
    bisaya: "Request Patient Type Verification",
    en: "Request Patient Type Verification",
  },
  "profile.menu.verifySub": {
    bisaya: "Apply as Senior, PWD, Pregnant, o Hinterlands",
    en: "Apply as Senior, PWD, Pregnant, or Hinterlands",
  },
  "profile.menu.chat": { bisaya: "Chat", en: "Chat" },
  "profile.menu.chatSub": {
    bisaya: "I-message ang imong care team nga secure",
    en: "Message your care team securely",
  },
  "profile.menu.records": { bisaya: "Records", en: "Records" },
  "profile.menu.recordsSub": {
    bisaya: "Tan-awa ang imong medical records ug history",
    en: "View your medical records and history",
  },
  "profile.menu.logoutSub": {
    bisaya: "Sign out sa imong account",
    en: "Sign out from your account",
  },
  "profile.field.name": { bisaya: "Ngalan", en: "Name" },
  "profile.field.dob": { bisaya: "Date of birth", en: "Date of birth" },
  "profile.field.sex": { bisaya: "Sex", en: "Sex" },
  "profile.field.address": { bisaya: "Address", en: "Address" },
  "profile.field.type": { bisaya: "Type", en: "Type" },
  "profile.field.contactNumber": {
    bisaya: "Contact number",
    en: "Contact number",
  },
  "profile.field.occupation": { bisaya: "Occupation", en: "Occupation" },
  "profile.field.phicNumber": { bisaya: "PHIC number", en: "PHIC number" },
  "profile.field.emergencyContact": {
    bisaya: "Emergency contact",
    en: "Emergency contact",
  },
  "profile.field.emergencyContactNumber": {
    bisaya: "Emergency contact number",
    en: "Emergency contact number",
  },
  "profile.placeholder.occupation": {
    bisaya: "e.g. Magtutudlo",
    en: "e.g. Teacher",
  },
  "profile.placeholder.fullName": { bisaya: "Full name", en: "Full name" },
  "profile.helper.contactFormat": {
    bisaya: "Gamit og 11 digits sa 09XXXXXXXXX format.",
    en: "Use 11 digits in 09XXXXXXXXX format.",
  },
  "profile.helper.emergencyContactFormat": {
    bisaya: "Optional. Gamit og 11 digits sa 09XXXXXXXXX format.",
    en: "Optional. Use 11 digits in 09XXXXXXXXX format.",
  },
  "profile.editProfileInfo": {
    bisaya: "Edit Profile Info",
    en: "Edit Profile Info",
  },
  "profile.saveChanges": { bisaya: "I-save ang changes", en: "Save changes" },
  "profile.loadingProfile": {
    bisaya: "Ga-load sa profile...",
    en: "Loading profile...",
  },
  "profile.notProvided": { bisaya: "Wala gihatag", en: "Not provided" },
  "profile.notSpecified": { bisaya: "Wala gi-specify", en: "Not specified" },
  "profile.patientFallback": { bisaya: "Pasyente", en: "Patient" },
  "profile.patientNumbered": {
    bisaya: "Pasyente #{id}",
    en: "Patient #{id}",
  },
  "profile.ageUnavailable": { bisaya: "Wala'y age", en: "Age unavailable" },
  "profile.age": { bisaya: "{age} ka tuig", en: "{age} yrs old" },
  "profile.type.none": { bisaya: "None", en: "None" },
  "profile.notice.imageUpdated": {
    bisaya: "Na-update ang profile image.",
    en: "Profile image updated.",
  },
  "profile.notice.infoUpdated": {
    bisaya: "Na-update ang personal info.",
    en: "Personal info updated.",
  },
  "profile.err.loadFailed": {
    bisaya: "Dili ma-load ang profile.",
    en: "Unable to load profile.",
  },
  "profile.err.readImage": {
    bisaya: "Dili mabasa ang napili nga image.",
    en: "Unable to read selected image.",
  },
  "profile.err.pickImage": {
    bisaya: "Dili makapili og image niini nga device.",
    en: "Unable to pick an image on this device.",
  },
  "profile.err.updateImage": {
    bisaya: "Dili ma-update ang profile image.",
    en: "Unable to update profile image.",
  },
  "profile.err.updateInfo": {
    bisaya: "Dili ma-update ang personal info.",
    en: "Unable to update personal info.",
  },
  "profile.err.contactInvalid": {
    bisaya: "Ang contact number kinahanglan 11 digits ug magsugod sa 09.",
    en: "Contact number must be 11 digits and start with 09.",
  },
  "profile.err.emergencyContactInvalid": {
    bisaya:
      "Ang emergency contact number kinahanglan 11 digits ug magsugod sa 09.",
    en: "Emergency contact number must be 11 digits and start with 09.",
  },
  "profile.logoutModal.title": {
    bisaya: "Kumpirma ang log out",
    en: "Confirm log out",
  },
  "profile.logoutModal.text": {
    bisaya: "Sigurado ka nga gusto nimo mo-log out?",
    en: "Are you sure you want to log out?",
  },
} satisfies Record<string, Entry>;

export type TranslationKey = keyof typeof translations;
