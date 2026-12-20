# School Management ERP audit aur step-wise repair prompts

19 December 2026 • Laravel project • XAMPP workspace

**Sabse pehle school scope, account status aur role administration fix karein.** Ek role ko module kholne ki permission dena aur us module mein sirf authorized school/child ka data dikhana do alag checks hain. Is project mein generic records screen par kuch checks hain, lekin kai specialist screens apni independent queries chalati hain. Sirf sidebar ya role checkboxes badalne se ye problems solve nahi hongi.

## Kya verify hua

| Check | Result |
|---|---|
| Installed MySQL, read-only aggregate checks | 7 schools, 8 users, 6 roles, 58 permissions aur 195 role–permission assignments. 40 configured modules ke liye expected permission slugs, tables aur configured columns present the. |
| Current assignments | School-scope users without school = 0. Unrecognized role names = 0. Explicit false module override wale schools = 0. Ek Student/Parent account name lookup se resolve hua. Identity ka manual verification nahi hua. |
| Role grants in MySQL | Super Admin 58, School Admin 44, Branch Admin 48, Teacher 20, Accountant 11, Student/Parent 14. Grant count permission ki correctness ka proof nahi hai. |
| Automated baseline | PHP 8.2.12, PHPUnit 11.5.58, isolated SQLite in memory. **19 tests pass, 457 assertions.** Installed project database par migration, seed ya write tests nahi chalaye. |
| Application inventory | Laravel route registry mein 146 entries, framework routes included. Routes, auth model/middleware, four application controllers, ERP field definitions, relevant migrations/seeders, Blade actions aur existing tests inspect kiye. Public ERP JavaScript ka syntax check hua. |
| Evidence ki limit | Neeche ke findings current source se trace kiye gaye hain. Inhe individually browser mein reproduce nahi kiya gaya. Live role-by-role browser sessions, external email/payment delivery, aur real concurrent MySQL writes unverified hain. Counts is workspace ke hain. |

**P0** pehle karein, kyunki identity, school access ya student privacy affect ho sakti hai. **P1** paise, records, recovery ya module workflow ko affect karta hai. **P2** bounded workflow ya display problem hai. Priority repair order ka signal hai, observed incident ka claim nahi.

## Prompts kaise use karein

Ek baar mein ek numbered prompt AI ko dein. Har prompt ke baad usi section ka acceptance check chalwayein aur changed files aur test results dekhein. Pehle steps 01–08 karein, phir P1 findings aur ant mein P2. Tests ke liye disposable database aur synthetic records use karein. Neeche controller names `app/Http/Controllers/` ke relative hain. Method names search karne par location mil jayegi, chahe edits ke baad line numbers badal jayein.

## 01 · P0 · School role ke liye school assignment

**Code evidence** — PlatformController::teamSave (1149), teamUpdateRole (1174), schoolDashboard (136), ErpController::scopedSchoolId (125), ExtendedSuiteController::activeSchoolId (471).

School-scope role bina school ke save ho sakta hai. Role change sirf naam update karta hai. Aise account mein generic lists global, dashboard aur fees pehle school par ja sakte hain. Current MySQL mein aisa account zero tha.

**Copy-paste prompt**

> Sirf School role ke liye school assignment par kaam karo. Role scope se school assignment validate karo. Ek shared context banao jo unassigned school user ko block kare aur legitimate platform oversight aur impersonation preserve kare. Team create/edit mein school selection aur existing incomplete accounts ka review jodo. Acceptance tests mein ye verify karo. Do schools, assigned aur unassigned custom Librarian, platform user aur impersonation ke expected rows verify karo. Changed files aur actual test results batao.

## 02 · P0 · School suspension aur login

**Code evidence** — PlatformController::schoolTerminate (872), ErpController::login (53), quickLogin (114), bootstrap/app.php.

Suspend action school status badalta hai. Normal login credentials aur existing protected routes par school/account active status check nahi milta. Local demo login role ka pehla user select karta hai.

**Copy-paste prompt**

> Sirf School suspension aur login par kaam karo. Account aur school status validation ko login aur authenticated requests mein lagao. Local demo ko explicit demo accounts tak rakho. Platform operator ko suspended school manage karne do. Acceptance tests mein ye verify karo. Suspension se pehle khuli school session aur fresh login dono check karo. Reactivation aur platform management bhi verify karo. Changed files aur actual test results batao.

## 03 · P0 · School administrator onboarding aur reset

**Code evidence** — PlatformController::schoolStore (319), schoolSecurityReset (836), resources/views/platform/schools/create.blade.php:37.

Form credential delivery ka signal deta hai. Naye admin ka random password generate hota hai lekin is flow mein invite/delivery nahi hai. Existing email par admin creation silently skip hoti hai. Reset fallback school ke verified admin ke bahar account select kar sakta hai.

**Copy-paste prompt**

> Sirf School administrator onboarding aur reset par kaam karo. School-bound admin ki identity explicit karo. Duplicate email ko clear validation do, valid onboarding ke liye one-time set-password invitation banao aur delivery failure ka retry rakho. Reset ko verified school admin tak limit karo. Acceptance tests mein ye verify karo. New admin invite se login kar sake. Duplicate contact aur missing admin case doosre account ko badle bina clear result de. Delivery test fake mailer par chalao. Changed files aur actual test results batao.

## 04 · P0 · Role identity aur delegated administration

**Code evidence** — app/Models/User.php::isSuperAdmin, PlatformController::createRole (1432), teamSave (1149), saveRolePermissions (1416), permissions middleware in routes/web.php.

Elevated access role display names se decide hota hai. Custom role creation reserved legacy names consistently protect nahi karti. Team/settings permissions mein assignable privilege ceiling bhi nahi hai.

**Copy-paste prompt**

> Sirf Role identity aur delegated administration par kaam karo. Protected role identity ko stable system ID/slug se resolve karo. Legacy aliases ka reviewed migration rakho. Role assignment, creation aur permission edits ke server-side delegation rules enforce karo. Acceptance tests mein ye verify karo. Custom role ko naam badalne se system privilege na mile. Delegated manager approved roles manage kar sake. Existing legitimate owner access preserve ho. Changed files aur actual test results batao.

## 05 · P1 · Role settings save, delete aur default setup

**Code evidence** — PlatformController::saveRolePermissions (1416), deleteRole (1465), resources/views/platform/settings.blade.php:666, database/seeders/DatabaseSeeder.php, RolesAndPermissionsSeeder.php:154.

Owner ke checkboxes save ho jaate hain lekin effective access full rehta hai. Custom role delete se assigned users ka role string orphan hota hai. Save pehle grants delete karta hai. Default seed sirf factory user banata hai, jabki role seeder dobara chalane par edited grants aur demo credentials overwrite karta hai.

**Copy-paste prompt**

> Sirf Role settings save, delete aur default setup par kaam karo. Default installation mein production role catalog idempotently initialize karo aur demo users ko opt-in rakho. Owner settings read-only karo. Grants transaction mein sync karo. In-use role delete ko reassignment ke saath handle karo. Acceptance tests mein ye verify karo. Fresh disposable DB, customized grants ke baad second seed, empty selection, failed save aur assigned custom role deletion check karo. Existing role tests ko new contract ke saath align karo. Changed files aur actual test results batao.

## 06 · P0 · Student/Parent identity aur private records

**Code evidence** — app/Models/User.php::linkedStudentId, ErpController::records (192), config/erp.php chat_messages, SuiteController::hpc (39), ExtendedSuiteController::certificateGenerator (36).

Student mapping display name se pehla match leti hai. Same-name students ambiguous hain. HPC aur certificate selectors sab active students load karte hain. Chat records mein sender/recipient text hai, generic student_id filter apply nahi hota.

**Copy-paste prompt**

> Sirf Student/Parent identity aur private records par kaam karo. Verified user–student/guardian linkage add karo. Ambiguous legacy mappings manual review mein bhejo. Progress card, certificate aur chat mein linked child/participant scope use karo. Acceptance tests mein ye verify karo. Same-name students, renamed user, unlinked parent aur do authorized children ke fixtures se expected records aur empty state assert karo. Changed files aur actual test results batao.

## 07 · P0 · Online exam authoring aur participant access

**Code evidence** — routes/web.php suite exams routes, SuiteController::examQuestions (363), resources/views/suite/exam-questions.blade.php:19, ExtendedSuiteController::examAttempt (48), examSubmit (61).

Student role aur question bank same module grant use karte hain. Bank correct options render karta hai. Attempt page school roster aur attempt history load karta hai. Submission mein selected student ke liye sirf existence validate hota hai.

**Copy-paste prompt**

> Sirf Online exam authoring aur participant access par kaam karo. Authoring, learner attempt aur staff review alag authorize karo. Learner ko verified student, eligible exam aur apni history se bind karo. Learner response se answer key hatao. Acceptance tests mein ye verify karo. Staff authoring aur eligible learner submission pass hon. Learner view mein answer key, peer selector aur peer history absent hon. Scores sahi persist hon. Changed files aur actual test results batao.

## 08 · P0 · Reports, assistant aur dashboard activity ka scope

**Code evidence** — PlatformController::reportFeeCollections (1672), reportIncomeExpense (1684), reportAttendanceTrends (1710), schoolDashboard (136), SuiteController::reports360 (255), aiAssistant (116).

Accountant aur School Admin ko milne wale reports all-school queries chalate hain. Report tabs alag financial, staff aur academic data load karte hain. Assistant aggregates aur school dashboard activity feed bhi global hain.

**Copy-paste prompt**

> Sirf Reports, assistant aur dashboard activity ka scope par kaam karo. Shared school context aur subject permission har query, dropdown, total aur report tab par apply karo. Activity rows ko tenant se bind karo aur unclassified historical entries platform tak rakho. Acceptance tests mein ye verify karo. School A/B ke distinct amounts aur names se rows, totals, assistant response aur activity verify karo. Authorized platform roll-up bhi test karo. Changed files aur actual test results batao.

## 09 · P0 · Import aur Undo Center authorization

**Code evidence** — routes/web.php suite import/undo group, SuiteController::importHub (148), importUndo (218), undoCenter (231), undoSetting (238), restoreStudent (249).

Generic records.write se import, deleted-student restore aur platform setting rollback routes khulte hain. Batch/history lists aur actions school aur target-module grant se constrain nahi hain.

**Copy-paste prompt**

> Sirf Import aur Undo Center authorization par kaam karo. Preview, execute aur undo ko target school/module se authorize karo. Settings rollback ko dedicated platform authority do. Restore sirf deleted, permitted student par lagao. UI actions same rules follow karein. Acceptance tests mein ye verify karo. Teacher, Accountant, custom writer aur authorized platform operator ke allowed/denied outcomes aur unchanged out-of-scope data verify karo. Changed files aur actual test results batao.

## 10 · P1 · Academic aur operations suite mein school isolation

**Code evidence** — SuiteController::idCards (106), payrollSlip (330), courseManage (338), roomsFinder (390), ExtendedSuiteController::labDesk (90), reunions (153), libraryIssues (235), transportBoarding (269), hostelAllocations (297).

Generic ERP pages ki school restriction in dedicated workspaces mein uniformly reuse nahi hoti. Kai lists sab schools leti hain, detail IDs sirf primary key se load hote hain aur related student/resource ke liye sirf existence check hai.

**Copy-paste prompt**

> Sirf Academic aur operations suite mein school isolation par kaam karo. In named workspaces ke list, detail, print, write aur return actions ko effective school aur permitted parent record se bind karo. Library/transport learner views ko linked child tak rakho. Reunions ki public RSVP ka intended public access preserve karo. Acceptance tests mein ye verify karo. Har listed workflow ke liye same-school success aur two-school boundary assert karo. Related selector options aur child-table writes bhi cover karo. Changed files aur actual test results batao.

## 11 · P1 · Student profile ke sensitive tabs

**Code evidence** — ExtendedSuiteController::studentProfile (853), resources/views/suite/student-profile.blade.php, routes/web.php suite.students.profile.

Profile entry ko module.students grant chahiye. Controller fees, health aur dusre domains ka data bhi load karta hai. School boundary same-school Teacher ke finance/health grants ka substitute nahi hai.

**Copy-paste prompt**

> Sirf Student profile ke sensitive tabs par kaam karo. Har profile tab, summary aur underlying query ko uske module permission se gate karo. Default profile par restricted fields bhi filter karo. Acceptance tests mein ye verify karo. Teacher with students but without fees/health, full School Admin aur limited custom role se visible tabs, amounts aur direct tab selection check karo. Changed files aur actual test results batao.

## 12 · P1 · Fee due date, collection aur reversal

**Code evidence** — ExtendedSuiteController::feesCollect (688), feeRevert (373), feesWorkspace (483).

Collection pending fee ka day payment day se replace karti hai. Reversal status Pending karta hai, original due date recover nahi hoti. Reversal query mein school aur current Paid state ki shart bhi missing hai.

**Copy-paste prompt**

> Sirf Fee due date, collection aur reversal par kaam karo. Due date aur payment timestamp alag persist karo. Collection/reversal ko authorized school, valid transition aur audit trail se bind karo. Legacy dates ke liye unknown values honestly handle karo. Acceptance tests mein ye verify karo. Due 1 July, collected 10 July, reversed 12 July fixture par due 1 July rahe. Repeated reversal aur wrong-school mutation ka zero financial effect ho. Changed files aur actual test results batao.

## 13 · P1 · Platform billing mein partial payments

**Code evidence** — PlatformController::schoolInvoicePay (689), billing (1201), KPI queries near 1242.

Outstanding aur overdue non-paid invoices ka full total sum karte hain. Partial payment subtract nahi hota. Mark Paid paid_amount sync nahi karta. Monthly collection mein month filter hai, year filter nahi.

**Copy-paste prompt**

> Sirf Platform billing mein partial payments par kaam karo. Invoice status aur amount fields reconcile karo. Outstanding ko unpaid balance se aur collections ko applicable period/payment amounts se calculate karo. Existing Paid/Partial data ka safe handling rakho. Acceptance tests mein ye verify karo. ₹1,000 invoice, ₹400 paid par outstanding ₹600 ho. Settlement ke baad zero ho. Last year ka same month current KPI mein include na ho. Changed files aur actual test results batao.

## 14 · P1 · Fee discounts ka Apply action

**Code evidence** — resources/views/suite/fees/_catalog.blade.php:121, ExtendedSuiteController::feesCollect (688).

Discount table hard-coded examples dikhati hai. Apply aur modal generic collection page kholte hain. Collection handler discount rule, adjustment ya net amount persist nahi karta, jabki instructions automatic deduction batati hain.

**Copy-paste prompt**

> Sirf Fee discounts ka Apply action par kaam karo. Displayed fee-discount workflow complete karo. School-scoped rule select, authorized assignment, fixed/percentage calculation, net payable aur receipt/audit persistence implement karo. Acceptance tests mein ye verify karo. ₹1,000 fee par 10% discount se collectible aur receipt ₹900 hon. Fixed discount, zero floor, reversal aur repeat collection cover karo. Changed files aur actual test results batao.

## 15 · P1 · Fee bulk assignment aur unassignment

**Code evidence** — ExtendedSuiteController::feesAssign (718), feesUnassign (765), feesCarryForward (813).

Assign/carry-forward har submit mein naye rows insert karte hain. Batch transaction aur operation identity missing hai. Unassign selected students ki same-name sab pending rows delete karta hai, term/due date differentiate nahi karta.

**Copy-paste prompt**

> Sirf Fee bulk assignment aur unassignment par kaam karo. Bulk operation ko atomic aur retry-safe karo. Fee assignment/batch identity use karo. Empty ya inactive targets reject karo. Unassignment exact selected liability tak rakho. Acceptance tests mein ye verify karo. Same title ke do terms, same request retry, archived student aur partial failure fixture par amounts aur remaining rows verify karo. Changed files aur actual test results batao.

## 16 · P1 · Canteen wallet debit aur order

**Code evidence** — SuiteController::canteenCharge (75), ExtendedSuiteController::canteenTopup (211).

Balance read/check, decrement aur order insert separate hain. Parallel purchases balance se zyada authorize kar sakti hain. Order insert fail ho to debit phir bhi reh sakta hai.

**Copy-paste prompt**

> Sirf Canteen wallet debit aur order par kaam karo. Authorized wallet aur order ko ek transaction mein handle karo. Atomic sufficient-balance check, payment-mode validation aur duplicate submission protection lagao. Acceptance tests mein ye verify karo. ₹100 wallet par do ₹80 purchases mein sirf ek settle ho. Order failure par balance unchanged ho. Is concurrency case ko disposable MySQL par bhi test karo. Changed files aur actual test results batao.

## 17 · P1 · CSV preview aur import consistency

**Code evidence** — ExtendedSuiteController::importDryRun (430), SuiteController::importRun (158).

Dry run first column ke presence se validity batata hai. Duplicate admission aur invalid field values ka shared validation nahi hai. Commit row-by-row aur batch entry sabse aakhir mein hoti hai. Mid-file failure par untracked partial import reh sakta hai.

**Copy-paste prompt**

> Sirf CSV preview aur import consistency par kaam karo. Preview aur commit ke liye common CSV parser/validator banao. Quoted multiline values aur exact header handle karo. Batch, generated class aur imported rows atomically save karo. Acceptance tests mein ye verify karo. Duplicate admission on second row, invalid email, quoted newline aur valid file verify karo. Invalid import mein created rows zero hon aur error row identifiable ho. Changed files aur actual test results batao.

## 18 · P1 · Lead conversion aur class selection

**Code evidence** — SuiteController::convertLead (11).

Existing classes mein school ki pehli class choose hoti hai, lead ka target ignore hota hai. Already converted record par repeat action duplicate admission bana sakta hai. Student insert aur lead status update separate hain.

**Copy-paste prompt**

> Sirf Lead conversion aur class selection par kaam karo. Authorized lead conversion mein requested class resolve karo. Converted student reference persist karo aur conversion atomic, retry-safe banao. Missing class ko explicit handling do. Acceptance tests mein ye verify karo. Do existing classes ke saath second class target karo. Repeat conversion par original student hi rahe aur failed conversion par lead consistent ho. Changed files aur actual test results batao.

## 19 · P1 · Promotions aur QR attendance

**Code evidence** — ExtendedSuiteController::promoteStore (338), promoteUndo (360), qrCheckin (395), ErpController::save admission uniqueness.

Promotion source/target class existence dekhta hai, school pairing enforce nahi karta. Old undo later promotion overwrite kar sakta hai. QR lookup admission number globally match karta hai jabki admission school ke andar unique hai.

**Copy-paste prompt**

> Sirf Promotions aur QR attendance par kaam karo. Promotion ko same-school transition + atomic history ke saath bind karo. Undo mein latest applicable transition verify karo. Attendance lookup current school mein karo aur log/attendance write together karo. Acceptance tests mein ye verify karo. Do schools mein same admission number aur successive A→B→C promotions test karo. Old undo C ko restore na kare aur correct school mein hi attendance lage. Changed files aur actual test results batao.

## 20 · P1 · Hostel, library aur room availability

**Code evidence** — ExtendedSuiteController::hostelAllocate (309), libraryIssueStore (247), libraryReturn (263), roomBookingApprove (143), config/erp.php copies/capacity.

Hostel har insert par occupied badhata hai, bed conflict/capacity guard nahi hai. Library issues copies limit check nahi karte. Room approval same room/date/slot ke conflicts check nahi karta.

**Copy-paste prompt**

> Sirf Hostel, library aur room availability par kaam karo. Hostel allocation, library circulation aur room approval par unke existing capacity rules enforce karo. Inventory check aur mutation transaction mein rakho. Repeat return/allocation ka predictable result do. Acceptance tests mein ye verify karo. One bed, one copy aur one room slot ke fixtures mein first valid action pass, conflicting action reject aur counts consistent hon. Changed files aur actual test results batao.

## 21 · P1 · Reunion ki waitlist aur check-in

**Code evidence** — ExtendedSuiteController::publicRsvpSubmit (184), rsvpCheckin (205).

Seats ke liye sirf Confirmed rows count hoti hain. Check-in par status Checked In ho jaata hai, isliye occupied seat phir available dikh sakti hai. Check-in mein waitlist status guard bhi nahi hai.

**Copy-paste prompt**

> Sirf Reunion ki waitlist aur check-in par kaam karo. Confirmed aur checked-in ko occupied seats mein count karo. Capacity decision atomic karo aur eligible RSVP hi check-in ho. Repeat submission/check-in ka clear behavior rakho. Acceptance tests mein ye verify karo. Capacity 1, ek confirmed attendee check-in ke baad doosra RSVP waitlist ho. Waitlisted check-in aur concurrent last-seat case test karo. Changed files aur actual test results batao.

## 22 · P2 · LMS re-enrollment

**Code evidence** — ExtendedSuiteController::courseEnroll (12), courseComplete (26).

Existing enrollment par updateOrInsert progress ko 10 aur created_at ko current time kar deta hai. Completed enrollment ka completed_at purana reh sakta hai aur progress 10 ho jaati hai.

**Copy-paste prompt**

> Sirf LMS re-enrollment par kaam karo. Initial enrollment aur existing enrollment update alag handle karo. Course completion aur certificate state consistent rakho. Missing enrollment par accurate response do. Acceptance tests mein ye verify karo. 100% complete student ko same course mein repeat enroll karne par progress, completion aur original enrollment date preserve hon. Changed files aur actual test results batao.

## 23 · P2 · Read-only role ke buttons aur optional dropdowns

**Code evidence** — PlatformController::schoolDashboard (136), ExtendedSuiteController::feesWorkspace (483), resources/views/suite/library-issues.blade.php, ErpController::references (174), config/erp.php:74.

Collect Fees shortcut sirf module.fees check karta hai, destination records.write bhi maangti hai. Library screen par write form read-only viewer ko bhi milta hai. Generic reference loader ?@classes aur ?@schools ko lookup nahi samajhta, isliye optional relationships ka picker/display toot jaata hai.

**Copy-paste prompt**

> Sirf Read-only role ke buttons aur optional dropdowns par kaam karo. Action visibility ko endpoint ke actual permissions se align karo. Generic form/list/export mein nullable reference type normalize karo aur empty relationship ko handle karo. Acceptance tests mein ye verify karo. Student/Parent ko allowed read view mile, blocked write shortcut absent ho. LMS class aur KB school optional picker blank aur selected dono values se round-trip karein. Changed files aur actual test results batao.

## 24 · P2 · Login log aur saved reports

**Code evidence** — ErpController::login, PlatformController::reportLoginLogs (1607), reportLoginLogsClear (1636), ExtendedSuiteController::saveReportView (455), SuiteController::reports360 (255).

Login activity erp_activity mein jaati hai, report login_logs padhti hai. Login logs ki view permission clear action bhi grant karti hai. Saved 360 view insert hota hai lekin reports360 mein reload/apply path nahi milta.

**Copy-paste prompt**

> Sirf Login log aur saved reports par kaam karo. Successful login se canonical login log likho, destructive clear ka distinct privilege rakho. Saved report view ko owner/school ke saath list, restore aur validated filters apply karne ka flow complete karo. Acceptance tests mein ye verify karo. Fresh login ek baar report mein aaye. View-only auditor clear na kar sake. Saved report reopen karne par same authorized tab aur filters lagen. Changed files aur actual test results batao.

## 25 · P2 · Dashboard ke birthdays aur upcoming events

**Code evidence** — PlatformController::schoolDashboard (136), resources/views/erp/school-dashboard.blade.php:198.

Birthdays panel pehle chaar active student rows leta hai, DOB ya week filter nahi hai. Upcoming exams oldest dates se start hote hain aur past dates exclude nahi hoti.

**Copy-paste prompt**

> Sirf Dashboard ke birthdays aur upcoming events par kaam karo. Sirf supported date data se birthday panel populate karo, ya DOB unavailable hone par honest empty state do. School-local today se upcoming exams filter karo. Acceptance tests mein ye verify karo. Past/future exams mix par sirf upcoming dikhen. DOB unavailable ya matching birthday absent ho to kisi arbitrary student ka naam birthday mein na aaye. Changed files aur actual test results batao.

## 26 · P1 · School backup aur recovery claim

**Code evidence** — PlatformController::schoolBackupCreate (533), schoolBackupDownload (562), resources/views/platform/schools/backups.blade.php.

Snapshot 11 listed tables export karta hai. LMS, hostel allocations aur doosre dependent data missing hain. UI file copy ko disaster recovery batati hai, jabki listed flow file ko DB mein restore nahi karta. Same school mein same second ke backups ek file path use kar sakte hain.

**Copy-paste prompt**

> Sirf School backup aur recovery claim par kaam karo. Backup ka actual manifest aur recovery contract define karo. Unique files aur verified writes use karo. UI mein accurate coverage aur tested recovery instructions do. Full recovery claim rakhne par dependent records ka disposable round-trip prove karo. Acceptance tests mein ye verify karo. Do rapid backups alag artifacts hon. Sample school ke selected records aur dependencies restore/compare karo. Unsupported data aur manual steps clearly visible hon. Changed files aur actual test results batao.

## Final verification prompt

> Completed fixes ka regression review karo. Disposable fixtures mein do schools, same-name students, overlapping admission numbers, six built-in roles, ek custom read-only aur ek custom writer rakho. Har affected route par allowed operation, denied operation, visible data aur persisted side effects assert karo. School override aur platform impersonation bhi cover karo. Existing suite aur added tests chalao. Financial totals, retries aur concurrency disposable MySQL par verify karo. Har step ko pass, failed ya unverified mark karo aur evidence do.

**Existing baseline ka interpretation** — `tests/Feature/RolesPermissionsTest.php` generic student list isolation aur selected allow/deny checks cover karta hai. Accountant fee report test response OK check karta hai, report ke andar dono schools ki rows compare nahi karta. Existing fees test successful assignment aur collection ke baad Paid status check karta hai, due date preservation ya reversal nahi. Isliye baseline pass hone aur upar ke findings mein contradiction nahi hai.
